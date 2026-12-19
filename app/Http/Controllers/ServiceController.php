<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\AuditLogger;
use App\Services\BranchContext;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(
        protected PricingService $pricingService,
        protected BranchContext $branchContext
    ) {}

    public function index(Request $request): View
    {
        $categoryId = $request->query('category_id');
        $activeBranch = $this->branchContext->getActiveBranch();

        $categories = ServiceCategory::where('is_active', true)->orderBy('name')->get();

        $services = Service::with('category')
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->orderBy('category_id')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        // Tambahkan harga efektif cabang saat ini pada setiap item
        if ($activeBranch) {
            $services->getCollection()->transform(function ($service) use ($activeBranch) {
                $service->effective_price = $this->pricingService->priceFor($activeBranch->id, $service->id);
                $service->has_special_price = ($service->effective_price !== (int) $service->base_price);
                return $service;
            });
        }

        return view('services.index', compact('services', 'categories', 'categoryId', 'activeBranch'));
    }

    public function create(): View
    {
        $this->authorizeMasterManagement();

        $categories = ServiceCategory::where('is_active', true)->orderBy('name')->get();

        return view('services.create', compact('categories'));
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        Service::create($data);

        return redirect()->route('services.index')->with('status', 'Layanan berhasil ditambahkan.');
    }

    public function edit(Service $service): View
    {
        $this->authorizeMasterManagement();

        $categories = ServiceCategory::where('is_active', true)->orderBy('name')->get();

        return view('services.edit', compact('service', 'categories'));
    }

    public function update(ServiceRequest $request, Service $service, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $oldPrice = (int) $service->base_price;
        $oldActive = (bool) $service->is_active;

        $service->update($data);

        if ($oldPrice !== (int) $service->base_price || $oldActive !== (bool) $service->is_active) {
            $auditLogger->log(
                'service.price_updated',
                $service,
                ['base_price' => $oldPrice, 'is_active' => $oldActive],
                ['base_price' => (int) $service->base_price, 'is_active' => (bool) $service->is_active],
                $this->branchContext->getActiveBranchId()
            );
        }

        return redirect()->route('services.index')->with('status', 'Data layanan berhasil diperbarui.');
    }

    protected function authorizeMasterManagement(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->isOwner() && ! $user->isAdminCabang())) {
            abort(403, 'Hanya Owner atau Admin Cabang yang diizinkan mengelola master data layanan.');
        }
    }
}
