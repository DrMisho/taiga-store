<?php

namespace App\Http\Controllers\Web;

use App\Enums\TaxonomyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\TaxonomyRequest;
use App\Services\TaxonomyService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Global categories and tags, for both kinds and both portals.
 *
 * Merchants browse the active list and may add a missing entry (M-W07/08).
 * Renaming and (de)activating are administrator-only (A-W09): those routes
 * exist only under /admin.
 */
class TaxonomyController extends Controller
{
    public function __construct(private readonly TaxonomyService $taxonomies) {}

    public function index(Request $request, TaxonomyType $type): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'active' => ['nullable', 'boolean'],
        ]);

        $isAdmin = $request->user()->isAdmin();

        $entries = $type->modelClass()::query()
            ->searchPrefix($filters['q'] ?? null, ['name'])
            // Merchants only ever see what they can actually use.
            ->when(! $isAdmin, fn ($query) => $query->active()->orderBy('name'))
            ->when($isAdmin, fn ($query) => $query
                ->when(isset($filters['active']), fn ($query) => $query->where('is_active', (bool) $filters['active']))
                ->orderByDesc('id'))
            ->simplePaginate(30)
            ->withQueryString();

        return view('shared.taxonomies.index', ['type' => $type, 'entries' => $entries]);
    }

    public function store(TaxonomyRequest $request, TaxonomyType $type): RedirectResponse
    {
        $user = $request->user();

        // A merchant can only extend the catalogue while their store may sell.
        $user->store?->ensureCanSell();

        $entry = $this->taxonomies->findOrCreate($type, $request->validated('name'), $user);

        return $entry->wasRecentlyCreated
            ? back()->with('success', "تمت إضافة «{$entry->name}» وأصبح متاحًا لجميع المتاجر.")
            : back()->with('status', "«{$entry->name}» موجود مسبقًا في القائمة العامة، يمكنك استخدامه مباشرة.");
    }

    public function update(TaxonomyRequest $request, TaxonomyType $type, int $taxonomy): RedirectResponse
    {
        $this->taxonomies->rename($type->find($taxonomy), $request->validated('name'), $request->user());

        return back()->with('success', 'تم تعديل الاسم.');
    }

    public function toggle(Request $request, TaxonomyType $type, int $taxonomy): RedirectResponse
    {
        $entry = $type->find($taxonomy);
        $activate = ! $entry->is_active;

        $this->taxonomies->setActive($entry, $activate, $request->user());

        return back()->with('success', $activate ? 'تم التفعيل.' : 'تم التعطيل.');
    }
}
