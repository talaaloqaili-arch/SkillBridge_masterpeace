@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Manage Categories')
@section('subtitle', 'Group skills into categories. A category with skills cannot be deleted.')

@section('content')
  <div id="categoryManager"
       data-api-url="{{ url('/api/categories') }}"
       data-current-page="{{ $categories->currentPage() }}"
       data-initial-categories="{{ $categories->getCollection()->map(fn ($category) => [
         'id' => $category->id,
         'name' => $category->name,
         'description' => $category->description,
         'skills_count' => $category->skills_count,
       ])->values()->toJson() }}">
    <div id="categoriesMessage" class="flash" role="status" aria-live="polite" hidden></div>
    <form class="toolbar" id="categoryFilters" role="search" data-no-loading>
      <label class="sr-only" for="categorySearch">Search categories</label>
      <input id="categorySearch" class="inp" value="" placeholder="Search categories…">
      <button class="b by" type="submit" aria-label="Search categories"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
    </form>

    <div class="cols-wide">
      <section class="panel" aria-labelledby="categoriesHeading">
        <div class="panel-head">
          <h3 id="categoriesHeading"><i class="fa-solid fa-layer-group"></i> Skill categories</h3>
          <span id="categoriesCount" class="small mu">{{ $categories->total() }} {{ $categories->total() === 1 ? 'category' : 'categories' }}</span>
        </div>
        <div class="table-wrap">
          <table class="table categories-table">
            <thead><tr><th>Category</th><th>Skills</th><th scope="col">Actions</th></tr></thead>
            <tbody id="categoriesTable">
              @forelse($categories as $category)
                <tr>
                  <td><i class="fa-solid {{ $category->icon() }}"></i> <b>{{ $category->name }}</b>@if($category->description)<br><span class="xs mu">{{ \Illuminate\Support\Str::limit($category->description, 80) }}</span>@endif</td>
                  <td>{{ $category->skills_count }}</td>
                  <td><div class="actions category-actions">
                    <button class="b sm" type="button" aria-label="Edit {{ $category->name }}" data-edit-category="{{ $category->id }}"><i class="fa-solid fa-pen"></i></button>
                    <button class="b sm b-danger" type="button" aria-label="Delete {{ $category->name }}" data-delete-category="{{ $category->id }}" @disabled($category->skills_count)><i class="fa-solid fa-trash"></i></button>
                  </div></td>
                </tr>
              @empty
                <tr><td colspan="3" class="mu">No categories yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <nav id="categoriesPagination" class="cluster mt" aria-label="Categories pagination">
          @if($categories->lastPage() > 1)
            <span class="small mu">Page {{ $categories->currentPage() }} of {{ $categories->lastPage() }}</span>
            <button class="b sm" type="button" data-page="{{ $categories->currentPage() - 1 }}" @disabled($categories->onFirstPage())>Previous</button>
            <button class="b sm" type="button" data-page="{{ $categories->currentPage() + 1 }}" @disabled(!$categories->hasMorePages())>Next</button>
          @endif
        </nav>
      </section>

      <form id="categoryForm" class="panel stack" data-category-id="{{ $editing?->id ?? '' }}" data-no-loading novalidate>
        <div class="panel-head"><h3 id="categoryFormHeading"><i class="fa-solid {{ $editing ? 'fa-pen' : 'fa-plus' }}"></i> {{ $editing ? 'Edit category' : 'New category' }}</h3></div>
        <div class="field">
          <label for="categoryName">Name <span class="req">*</span></label>
          <input id="categoryName" name="name" value="{{ old('name', $editing?->name) }}" required maxlength="100" class="inp">
        </div>
        <div class="field">
          <label for="categoryDescription">Description</label>
          <textarea id="categoryDescription" name="description" rows="3" maxlength="1000" class="inp">{{ old('description', $editing?->description) }}</textarea>
        </div>
        <div class="form-actions">
          <button class="b" type="button" id="cancelCategoryEdit" @if(!$editing) hidden @endif>Cancel edit</button>
          <button class="b by" type="submit" id="saveCategoryButton">{{ $editing ? 'Save changes' : 'Create category' }}</button>
        </div>
      </form>
    </div>
  </div>

  @push('scripts')
    <script src="{{asset('js/admin/api.js')}}"></script>
    <script src="{{ asset('js/admin/categories.js') }}"></script>
  @endpush
@endsection
