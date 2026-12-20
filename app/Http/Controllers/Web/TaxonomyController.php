<?php

namespace App\Http\Controllers\Web;

use App\Enums\TaxonomyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\TaxonomyRequest;
use App\Models\Category;
use App\Services\TaxonomyService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Global categories (parent & child) and tags, for both portals.
 *
 * Merchants browse the active list and may add a missing parent category,
 * subcategory or tag (M-W07/08). Renaming, reassigning parent and
 * (de)activating are administrator-only (A-W09): those routes exist only under /admin.
 */
class TaxonomyController extends Controller
{
    public function __construct(private readonly TaxonomyService $taxonomies) {}

    public function index(Request $request, TaxonomyType $type): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'active' => ['nullable', 'boolean'],
            'parent_id' => ['nullable', 'string', 'max:20'],
        ]);

        $isAdmin = $request->user()->isAdmin();
        $isCategory = $type === TaxonomyType::Category;

        $query = $type->modelClass()::query()
            ->searchPrefix($filters['q'] ?? null, ['name']);

        if ($isCategory) {
            $query->with('parent:id,name')->withCount('children');

            $parentFilter = $filters['parent_id'] ?? null;

            if ($parentFilter === 'roots') {
                $query->whereNull('parent_id');
            } elseif ($parentFilter !== null && ctype_digit($parentFilter)) {
                $parentKey = (int) $parentFilter;
                $query->where(fn ($nested) => $nested->where('id', $parentKey)->orWhere('parent_id', $parentKey));
            }
        }

        $entries = $query
            // Merchants only ever see what they can actually use.
            ->when(! $isAdmin, fn ($q) => $q
                ->active()
                ->when($isCategory, fn ($cat) => $cat->orderByRaw('COALESCE(parent_id, id) ASC, parent_id IS NOT NULL ASC, id ASC'))
                ->when(! $isCategory, fn ($tag) => $tag->orderBy('name')))
            ->when($isAdmin, fn ($q) => $q
                ->when(isset($filters['active']), fn ($q2) => $q2->where('is_active', (bool) $filters['active']))
                ->when($isCategory, fn ($cat) => $cat->orderByRaw('COALESCE(parent_id, id) ASC, parent_id IS NOT NULL ASC, id ASC'))
                ->when(! $isCategory, fn ($tag) => $tag->orderByDesc('id')))
            ->simplePaginate(40)
            ->withQueryString();

        $parentCategories = $isCategory
            ? Category::query()
                ->roots()
                ->when(! $isAdmin, fn ($q) => $q->active())
                ->orderBy('id')
                ->pluck('name', 'id')
                ->all()
            : [];

        return view('shared.taxonomies.index', [
            'type' => $type,
            'entries' => $entries,
            'parentCategories' => $parentCategories,
        ]);
    }

    public function store(TaxonomyRequest $request, TaxonomyType $type): RedirectResponse
    {
        $user = $request->user();

        // A merchant can only extend the catalogue while their store may sell.
        $user->store?->ensureCanSell();

        $parentId = $type === TaxonomyType::Category ? $request->parentId() : null;
        $entry = $this->taxonomies->findOrCreate($type, $request->validated('name'), $user, $parentId);

        $kindLabel = $entry instanceof Category && $entry->isChild() ? 'التصنيف الفرعي' : $type->singular();

        return $entry->wasRecentlyCreated
            ? back()->with('success', "تمت إضافة {$kindLabel} «{$entry->name}» وأصبح متاحًا لجميع المتاجر.")
            : back()->with('status', "«{$entry->name}» موجود مسبقًا في القائمة العامة، يمكنك استخدامه مباشرة.");
    }

    public function update(TaxonomyRequest $request, TaxonomyType $type, int $taxonomy): RedirectResponse
    {
        $isCategory = $type === TaxonomyType::Category;

        $this->taxonomies->rename(
            $type->find($taxonomy),
            $request->validated('name'),
            $request->user(),
            $isCategory ? $request->parentId() : null,
            updateParent: $isCategory && $request->has('parent_id'),
        );

        return back()->with('success', $isCategory ? 'تم تحديث التصنيف.' : 'تم تعديل الاسم.');
    }

    public function toggle(Request $request, TaxonomyType $type, int $taxonomy): RedirectResponse
    {
        $entry = $type->find($taxonomy);
        $activate = ! $entry->is_active;

        $this->taxonomies->setActive($entry, $activate, $request->user());

        return back()->with('success', $activate ? 'تم التفعيل.' : 'تم التعطيل.');
    }
}
