<?php

namespace App\Http\Middleware;

use App\Services\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetActiveBranch
{
    public function __construct(
        protected BranchContext $branchContext
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            // Tolak user nonaktif
            if (! $user->is_active) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                abort(403, 'Akun Anda telah dinonaktifkan.');
            }

            // Dapatkan atau tentukan cabang aktif
            $activeBranch = $this->branchContext->getActiveBranch();

            if (! $activeBranch) {
                $defaultBranch = $user->defaultBranch();

                if (! $defaultBranch) {
                    abort(403, 'Anda tidak memiliki akses ke cabang manapun.');
                }

                $this->branchContext->setActiveBranch($defaultBranch);
                $activeBranch = $defaultBranch;
            }

            // Validasi otorisasi user terhadap cabang aktif
            if (! $user->hasBranchAccess($activeBranch)) {
                abort(403, 'Akses ke cabang ini ditolak.');
            }

            // Bagikan ke seluruh view Blade
            view()->share('activeBranch', $activeBranch);
            view()->share('accessibleBranches', $user->accessibleBranches());
        }

        return $next($request);
    }
}
