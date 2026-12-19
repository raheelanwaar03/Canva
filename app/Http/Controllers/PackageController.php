<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\PackagePayment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PackageController extends Controller
{
    /**
     * Get the user's current pending package/upgrade payment request, if any.
     */
    private function getPendingPayment(int $userId): ?PackagePayment
    {
        return PackagePayment::where('user_id', $userId)
            ->whereIn('status', ['pending', 0, '0'])
            ->with('package')
            ->latest()
            ->first();
    }

    // List all 4 packages
    public function index()
    {
        $packages = Package::all();
        $activePackage = auth()->user()?->activePackage;
        $pendingPayment = $this->getPendingPayment(auth()->id());

        return view('packages.index', compact('packages', 'activePackage', 'pendingPayment'));
    }

    public function checkout(Package $package)
    {
        $user = auth()->user();

        if ($this->getPendingPayment($user->id)) {
            return redirect()->route('packages.index')
                ->with('error', 'Your package upgrade request is already under review. Please wait until Admin approves or rejects it before submitting a new request.');
        }

        $activeSub = $user?->activePackage;

        $isUpgrade = false;
        $amountToPay = $package->price;

        if ($activeSub && $activeSub->package) {
            if ($package->id === $activeSub->package_id) {
                return redirect()->route('packages.index')->with('error', 'You already have this plan active.');
            }

            if ($package->price < $activeSub->package->price) {
                return redirect()->route('packages.index')->with('error', 'Downgrades are not permitted.');
            }

            $isUpgrade = true;
            $amountToPay = $package->price - $activeSub->package->price;
        }

        return view('packages.checkout', compact('package', 'isUpgrade', 'amountToPay'));
    }

    // Show Pending Verification Page
    public function pending()
    {
        $pendingPayment = auth()->user()->packagePayments()
            ->with('package')
            ->whereIn('status', ['pending', 0, '0'])
            ->latest()
            ->first();

        // If admin already approved it, let them go to dashboard
        if (auth()->user()->activePackage) {
            return redirect()->route('dashboard');
        }

        // If no pending payment exists, send them back to choose a package
        if (!$pendingPayment) {
            return redirect()->route('packages.index');
        }

        return view('packages.pending', compact('pendingPayment'));
    }

    // Submit payment proof
    public function submitPayment(Request $request, Package $package)
    {
        $request->validate([
            'trx_id' => 'required|string|max:100',
            'sender_number' => 'required|string|max:50',
            'screenshot' => [
                'required',                // Must be present
                'file',                    // Must be an uploaded file
                'image',                   // Must be a valid image
                'mimes:jpeg,jpg,png,webp', // Explicit formats
                'max:5120',                // Max 5MB
            ],
        ], [
            'screenshot.required' => 'Payment screenshot is strictly required. Please attach your payment receipt before submitting.',
            'screenshot.image'    => 'The uploaded file must be an image (JPG, PNG, or WEBP).',
            'screenshot.max'      => 'The screenshot size must not exceed 5MB.',
        ]);

        $user = auth()->user();

        return DB::transaction(function () use ($request, $package, $user) {
            // Lock user row to prevent simultaneous duplicate submissions
            User::where('id', $user->id)->lockForUpdate()->first();

            $existingPending = PackagePayment::where('user_id', $user->id)
                ->whereIn('status', ['pending', 0, '0'])
                ->lockForUpdate()
                ->first();

            if ($existingPending) {
                return redirect()->route('packages.index')
                    ->with('error', 'You already have a pending package request under review. Please wait until Admin approves or rejects it before submitting another one.');
            }

            $activeSub = $user->activePackage;
            $isUpgrade = false;
            $amountToPay = $package->price;

            if ($activeSub && $activeSub->package) {
                if ($package->id === $activeSub->package_id) {
                    return redirect()->route('packages.index')->with('error', 'You already have this plan active.');
                }

                if ($package->price < $activeSub->package->price) {
                    return redirect()->route('packages.index')->with('error', 'Downgrades are not permitted.');
                }

                if ($package->price > $activeSub->package->price) {
                    $isUpgrade = true;
                    $amountToPay = $package->price - $activeSub->package->price;
                }
            }

            $screenshotPath = $request->file('screenshot')->store('payments', 'public');

            PackagePayment::create([
                'user_id'        => $user->id,
                'package_id'     => $package->id,
                'amount'         => $amountToPay,
                'payment_method' => $request->input('payment_method', 'EasyPaisa'),
                'sender_number'  => $request->sender_number,
                'trx_id'         => $request->trx_id,
                'screenshot'     => $screenshotPath,
                'type'           => $isUpgrade ? 'upgrade' : 'new',
                'status'         => 'pending',
            ]);

            if ($isUpgrade) {
                return redirect()->route('packages.index')
                    ->with('success', 'Upgrade request submitted successfully! It is now under Admin review.');
            }

            // New user activation goes directly to Pending Approval screen
            return redirect()->route('packages.pending');
        });
    }

    // Display Rejection Screen
    public function rejected()
    {
        $user = auth()->user();

        // If user is already active, go to dashboard
        if ($user->activePackage) {
            return redirect()->route('dashboard');
        }

        $rejectedPayment = $user->packagePayments()
            ->with('package')
            ->where('status', 'rejected')
            ->latest()
            ->first();

        if (!$rejectedPayment) {
            return redirect()->route('packages.index');
        }

        $packages = Package::all();

        return view('packages.rejected', compact('rejectedPayment', 'packages'));
    }

    // Process Resubmission
    public function resubmit(Request $request, PackagePayment $payment)
    {
        $user = auth()->user();

        // Ensure user owns this payment record
        if ($payment->user_id !== $user->id) {
            abort(403);
        }

        $request->validate([
            'package_id'     => ['required', 'exists:packages,id'],
            'payment_method' => ['required', 'in:Easypaisa,JazzCash'],
            'sender_number'  => ['required', 'string', 'max:50'],
            'trx_id'         => ['required', 'string', 'max:100'],
            'screenshot'     => ['nullable', 'image', 'max:4096'],
        ]);

        $selectedPackage = Package::findOrFail($request->package_id);

        $screenshotPath = $payment->screenshot;
        if ($request->hasFile('screenshot')) {
            $screenshotPath = $request->file('screenshot')->store('payments', 'public');
        }

        // Update existing record back to pending status
        $payment->update([
            'package_id'     => $selectedPackage->id,
            'amount'         => $selectedPackage->price,
            'payment_method' => $request->payment_method,
            'sender_number'  => $request->sender_number,
            'trx_id'         => $request->trx_id,
            'screenshot'     => $screenshotPath,
            'status'         => 'pending',
            'admin_note'     => null, // Reset previous rejection reason
            'reviewed_by'    => null,
            'reviewed_at'    => null,
        ]);

        return redirect()->route('packages.pending');
    }

    public function upgradeCheckout(Package $package)
    {
        $user = auth()->user();

        if ($this->getPendingPayment($user->id)) {
            return redirect()->route('packages.index')
                ->with('error', 'Your package upgrade request is already under review. Please wait until Admin approves or rejects it before submitting a new request.');
        }

        $activeSub = $user->activePackage;
        $currentPackage = $activeSub?->package;

        if ($currentPackage) {
            if ($package->id === $currentPackage->id) {
                return redirect()->route('packages.index')->with('error', 'You already have this plan active.');
            }

            if ($package->price < $currentPackage->price) {
                return redirect()->route('packages.index')->with('error', 'Downgrades are not permitted.');
            }
        }

        // Calculate price difference
        $amountToPay = $package->price;
        if ($currentPackage && $currentPackage->price < $package->price) {
            $amountToPay = $package->price - $currentPackage->price;
        }

        return view('packages.checkout', [
            'package'        => $package,
            'currentPackage' => $currentPackage,
            'amountToPay'    => $amountToPay,
            'isUpgrade'      => true,
        ]);
    }

    public function submitUpgrade(Request $request, Package $package)
    {
        $request->validate([
            'trx_id'        => 'required|string|max:100',
            'sender_number' => 'required|string|max:50',
            'screenshot'    => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
        ], [
            'screenshot.required' => 'Payment screenshot is mandatory before submitting.',
        ]);

        $user = auth()->user();

        return DB::transaction(function () use ($request, $package, $user) {
            // Lock user row to prevent simultaneous duplicate submissions
            User::where('id', $user->id)->lockForUpdate()->first();

            $existingPending = PackagePayment::where('user_id', $user->id)
                ->whereIn('status', ['pending', 0, '0'])
                ->lockForUpdate()
                ->first();

            if ($existingPending) {
                return redirect()->route('packages.index')
                    ->with('error', 'Your package upgrade request is already under review. Please wait until Admin approves or rejects it before submitting a new request.');
            }

            $activeSub = $user->activePackage;
            $currentPackage = $activeSub?->package;

            if ($currentPackage && $package->price <= $currentPackage->price) {
                return redirect()->route('packages.index')
                    ->with('error', 'Please select a higher package to upgrade.');
            }

            $amountToPay = $package->price;
            if ($currentPackage && $currentPackage->price < $package->price) {
                $amountToPay = $package->price - $currentPackage->price;
            }

            $screenshotPath = $request->file('screenshot')->store('payments', 'public');

            PackagePayment::create([
                'user_id'        => $user->id,
                'package_id'     => $package->id,
                'amount'         => $amountToPay,
                'payment_method' => $request->input('payment_method', 'EasyPaisa'),
                'trx_id'         => $request->trx_id,
                'sender_number'  => $request->sender_number,
                'screenshot'     => $screenshotPath,
                'type'           => 'upgrade',
                'status'         => 'pending',
            ]);

            return redirect()->route('packages.index')
                ->with('success', 'Upgrade request submitted successfully! Awaiting admin review.');
        });
    }
}
