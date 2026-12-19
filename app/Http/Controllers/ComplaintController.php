<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintRequest;
use App\Http\Requests\UpdateComplaintRequest;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\AuditLogger;
use App\Services\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintController extends Controller
{
    public function __construct(
        protected BranchContext $branchContext,
        protected AuditLogger $auditLogger
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('orders.view');

        $branch = $this->branchContext->getActiveBranch();
        $status = $request->query('status', 'all');

        $query = Complaint::with(['order.customer', 'orderItem', 'handler'])
            ->whereHas('order', fn ($q) => $q->where('branch_id', $branch->id))
            ->latest('id');

        if ($status !== 'all' && array_key_exists($status, Complaint::STATUS_LABELS)) {
            $query->where('status', $status);
        }

        $complaints = $query->paginate(15)->withQueryString();

        $orders = Order::with('customer')
            ->where('branch_id', $branch->id)
            ->latest('received_at')
            ->limit(50)
            ->get();

        $statusLabels = Complaint::STATUS_LABELS;

        return view('complaints.index', compact('branch', 'complaints', 'orders', 'status', 'statusLabels'));
    }

    public function store(StoreComplaintRequest $request): RedirectResponse
    {
        $branch = $this->branchContext->getActiveBranch();

        $order = Order::withoutBranchScope()->findOrFail($request->validated('order_id'));
        if ($order->branch_id !== $branch->id) {
            abort(403, 'Anda tidak memiliki akses ke order cabang lain.');
        }

        $orderItemId = $request->validated('order_item_id');
        if ($orderItemId) {
            $belongs = OrderItem::where('id', $orderItemId)->where('order_id', $order->id)->exists();
            if (! $belongs) {
                return back()->withInput()->with('error', 'Item tidak sesuai dengan order yang dipilih.');
            }
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            // Simpan di private storage (disk 'local' -> storage/app/private/complaints)
            $photoPath = $request->file('photo')->store('complaints', 'local');
        }

        $complaint = Complaint::create([
            'order_id'      => $order->id,
            'order_item_id' => $orderItemId,
            'description'   => $request->validated('description'),
            'status'        => 'open',
            'photo_path'    => $photoPath,
            'handled_by'    => $request->user()->id,
        ]);

        $this->auditLogger->log(
            'complaint.created',
            $complaint,
            null,
            ['order_number' => $order->order_number, 'status' => 'open', 'has_photo' => $photoPath !== null],
            $branch->id
        );

        return redirect()
            ->route('complaints.index')
            ->with('status', "Komplain untuk order {$order->order_number} berhasil dicatat.");
    }

    public function update(UpdateComplaintRequest $request, Complaint $complaint): RedirectResponse
    {
        $branch = $this->branchContext->getActiveBranch();
        $order = Order::withoutBranchScope()->findOrFail($complaint->order_id);

        if ($order->branch_id !== $branch->id) {
            abort(403, 'Anda tidak memiliki akses ke komplain cabang lain.');
        }

        $oldValues = ['status' => $complaint->status, 'resolution' => $complaint->resolution];

        $complaint->update([
            'status'     => $request->validated('status'),
            'resolution' => $request->validated('resolution'),
            'handled_by' => $request->user()->id,
        ]);

        $this->auditLogger->log(
            'complaint.updated',
            $complaint,
            $oldValues,
            ['status' => $complaint->status, 'resolution' => $complaint->resolution],
            $branch->id
        );

        return back()->with('status', 'Status komplain berhasil diperbarui.');
    }

    public function photo(Complaint $complaint): StreamedResponse
    {
        Gate::authorize('orders.view');

        $branch = $this->branchContext->getActiveBranch();
        $order = Order::withoutBranchScope()->findOrFail($complaint->order_id);

        if ($order->branch_id !== $branch->id) {
            abort(403, 'Anda tidak memiliki akses ke foto komplain cabang lain.');
        }

        if (! $complaint->photo_path || ! Storage::disk('local')->exists($complaint->photo_path)) {
            abort(404, 'Foto komplain tidak ditemukan.');
        }

        return Storage::disk('local')->response($complaint->photo_path);
    }
}
