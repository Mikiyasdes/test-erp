<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StoreAccountRequest;
use App\Services\Accounting\AccountService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(AccountService $accountService): Response
    {
        return Inertia::render('Accounting/Accounts/Index', [
            'accounts' => $accountService->getTree(),
        ]);
    }

    public function store(
        StoreAccountRequest $request,
        AccountService $accountService
    ): RedirectResponse {
        $accountService->create($request->validated());

        return redirect()
            ->route('accounts.index')
            ->with('success', 'Account created successfully.');
    }
}