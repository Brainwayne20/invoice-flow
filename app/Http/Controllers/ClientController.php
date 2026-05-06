<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Http\Requests\StoreClientRequest;
use App\Support\Tenant;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class ClientController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */
    public function index(): Response
    {
        Tenant::abortIfMissing();

        $clients = Client::where('company_id', Tenant::id())
            ->latest()
            ->paginate(10)
            ->through(function ($client) {
                return [
                    'id' => $client->id,
                    'name' => $client->name,
                    'email' => $client->email,
                    'phone' => $client->phone,
                    'created_at' => $client->created_at->toDateString(),
                ];
            });

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */
    public function create(): Response
    {
        Tenant::abortIfMissing();

        return Inertia::render('Clients/Create');
    }

    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */
    public function store(StoreClientRequest $request): RedirectResponse
    {
        Tenant::abortIfMissing();

        $this->authorize('create', Client::class);

        Client::create([
            ...$request->validated(),
            'company_id' => Tenant::id(),
        ]);

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client created successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW (SAFE BINDING FIX)
    |--------------------------------------------------------------------------
    */
    public function show(Client $client): Response
    {
        Tenant::abortIfMissing();

        abort_unless(
            $client->company_id === Tenant::id(),
            403
        );

        $this->authorize('view', $client);

        return Inertia::render('Clients/Show', [
            'client' => $client,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE (SAFE BINDING FIX)
    |--------------------------------------------------------------------------
    */
    public function update(StoreClientRequest $request, Client $client): RedirectResponse
    {
        Tenant::abortIfMissing();

        abort_unless(
            $client->company_id === Tenant::id(),
            403
        );

        $this->authorize('update', $client);

        $client->update($request->validated());

        return back()->with('success', 'Client updated successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE (SAFE BINDING FIX)
    |--------------------------------------------------------------------------
    */
    public function destroy(Client $client): RedirectResponse
    {
        Tenant::abortIfMissing();

        abort_unless(
            $client->company_id === Tenant::id(),
            403
        );

        $this->authorize('delete', $client);

        $client->delete();

        return back()->with('success', 'Client deleted successfully.');
    }
}