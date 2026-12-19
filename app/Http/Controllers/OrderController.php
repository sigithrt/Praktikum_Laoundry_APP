<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrder;
use App\Http\Requests\OrderRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Service;
use App\Services\AuditLogger;
use App\Services\BranchContext;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected BranchContext $branchContext,
        protected PricingService $pricingService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('orders.view');

        $branch = $this->branchContext->getActiveBranch();

        $query = Order::with(['customer', 'creator'])
            ->withCount('items')
            ->where('branch_id', $branch->id)
            ->latest('received_at')
            ->latest('id');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('received_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('received_at', '<=', $request->date_to);
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->q);
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $orders = $query->paginate(20)->withQueryString();

        $statuses = [
            'all' => 'Semua Status',
            'received' => 'Diterima',
            'processing' => 'Diproses',
            'ready' => 'Siap Diambil',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        return view('orders.index', compact('orders', 'statuses', 'branch'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('orders.create');

        $branch = $this->branchContext->getActiveBranch();

        $services = Service::with('category')
            ->where('is_active', true)
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $today = now($branch->timezone ?? 'Asia/Makassar')->toDateString();

        // Harga efektif cabang hanya untuk estimasi tampilan POS; server tetap menghitung ulang saat store
        $servicePayload = $services->map(function (Service $service) use ($branch, $today) {
            return [
                'id' => $service->id,
                'code' => $service->code,
                'name' => $service->name,
                'category' => $service->category?->name ?? '-',
                'unit' => $service->unit,
                'effective_price' => $this->pricingService->priceFor($branch->id, $service->id, $today),
                'minimum_quantity' => (float) $service->minimum_quantity,
                'quantity_step' => (float) $service->quantity_step,
                'estimated_hours' => (int) $service->estimated_hours,
            ];
        })->values();

        $customers = Customer::orderBy('name')->get(['id', 'name', 'phone', 'type']);

        return view('orders.create', compact('branch', 'services', 'servicePayload', 'customers'));
    }

    public function store(OrderRequest $request, CreateOrder $createOrder): RedirectResponse
    {
        $branch = $this->branchContext->getActiveBranch();

        try {
            $order = $createOrder->execute($branch, $request->user(), $request->validated());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Order {$order->order_number} berhasil dibuat.");
    }

    public function show(Order $order): View
    {
        Gate::authorize('orders.view', $order);

        $branch = $this->branchContext->getActiveBranch();

        $order->load([
            'customer',
            'items.service',
            'items.statusHistories.changedBy',
            'payments.paymentMethod',
            'payments.receiver',
            'complaints.handler',
            'complaints.orderItem',
            'creator',
            'branch',
        ]);

        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('id')->get();
        $idempotencyKey = (string) Str::uuid();

        return view('orders.show', compact('order', 'branch', 'paymentMethods', 'idempotencyKey'));
    }

    public function cancel(Request $request, Order $order, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('orders.cancel', $order);

        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:1000'],
        ], [
            'cancel_reason.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        if (! in_array($order->status, ['received', 'processing'], true)) {
            return back()->withErrors(['cancel_reason' => 'Order tidak dapat dibatalkan pada status saat ini.']);
        }

        $oldStatus = $order->status;
        $order->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason' => $validated['cancel_reason'],
        ]);

        $auditLogger->log(
            'order.cancelled',
            $order,
            ['status' => $oldStatus],
            ['status' => 'cancelled', 'cancel_reason' => $validated['cancel_reason'], 'order_number' => $order->order_number],
            (int) $order->branch_id
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Order {$order->order_number} berhasil dibatalkan.");
    }

    public function receipt(Request $request, Order $order, AuditLogger $auditLogger): View
    {
        Gate::authorize('orders.view', $order);

        $paper = $request->query('paper') === '80' ? '80' : '58';

        $alreadyPrinted = AuditLog::where('subject_type', Order::class)
            ->where('subject_id', $order->id)
            ->whereIn('action', ['order.receipt_printed', 'order.receipt_reprinted'])
            ->exists();

        $auditLogger->log(
            $alreadyPrinted ? 'order.receipt_reprinted' : 'order.receipt_printed',
            $order,
            null,
            ['order_number' => $order->order_number, 'paper' => $paper],
            (int) $order->branch_id
        );

        $order->load(['customer', 'items', 'creator', 'branch']);

        return view('orders.receipt', compact('order', 'paper'));
    }

    protected function authorizeCashierOrAdmin(Request $request): void
    {
        $user = $request->user();

        if (! ($user && ($user->isOwner() || $user->isAdminCabang() || $user->isKasir()))) {
            abort(403, 'Hanya kasir, admin cabang, atau owner yang dapat melakukan transaksi order.');
        }
    }
}
