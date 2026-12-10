<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::orderBy('category_name')->get();

        // Number of equipment items in each category
        $counts = Equipment::selectRaw('category_id, COUNT(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        return view('categories.index', compact('categories', 'counts'));
    }

    public function store(Request $request): RedirectResponse
    {
        Category::forceCreate($request->validate($this->rules()));

        return redirect()->route('categories.index')->with('success', 'Category added.');
    }

    public function edit(Category $category): View
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->forceFill($request->validate($this->rules($category)))->save();

        return redirect()->route('categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if (Equipment::where('category_id', $category->id)->exists()) {
            return redirect()->route('categories.index')
                ->withErrors(['delete' => 'This category is used by equipment and cannot be deleted.']);
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Category deleted.');
    }

    private function rules(?Category $category = null): array
    {
        return [
            'category_name' => ['required', 'string', 'max:80', Rule::unique('categories', 'category_name')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}