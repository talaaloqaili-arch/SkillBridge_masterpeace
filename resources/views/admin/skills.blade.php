@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Manage Skills')
@section('subtitle', 'The skill catalog students choose from. Skills used by listings cannot be deleted.')

@section('content')
  {{-- From Uiverse.io by zeeshan_2112 - https://uiverse.io/zeeshan_2112/shy-rattlesnake-3 | MIT License, Copyright (c) zeeshan_2112 (zeeshan khan) --}}
  <div id="skillManager"
       data-api-url="{{ url('/api/skills') }}"
       data-current-page="{{ $skills->currentPage() }}"
       data-initial-skills="{{ $skills->getCollection()->map(fn ($skill) => [
         'id' => $skill->id,
         'name' => $skill->name,
         'category_id' => $skill->category_id,
         'description' => $skill->description,
         'listings_count' => $skill->listings_count,
       ])->values()->toJson() }}">
    <div id="skillsMessage" class="flash" role="status" aria-live="polite" hidden></div>

    <form class="toolbar" id="skillFilters" method="GET" action="{{ route('admin.skills.index') }}" role="search" data-no-loading>
      <label class="sr-only" for="skillSearch">Search skills</label>
      <input id="skillSearch" name="q" class="inp" value="{{ $filters['q'] ?? '' }}" placeholder="Search skills…">
      <label class="sr-only" for="skillCategoryFilter">Category</label>
      <select id="skillCategoryFilter" name="category" class="inp">
        <option value="">All categories</option>
        @foreach($categories as $category)
          <option value="{{ $category->id }}" @selected(($filters['category'] ?? '') == $category->id)>{{ $category->name }}</option>
        @endforeach
      </select>
      <button class="b by" type="submit">Filter</button>
    </form>

    <div class="cols-wide">
      <section class="panel sb-skill-ticket" aria-labelledby="skillsHeading">
        <div class="sb-skill-ticket__main">
          <div class="panel-head sb-skill-ticket__head">
            <h3 id="skillsHeading"><i class="fa-solid fa-toolbox"></i> Skill catalog</h3>
            <span id="skillsCount" class="small mu">{{ $skills->total() }} skills</span>
          </div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Skill</th><th>Category</th><th>Students</th><th>Listings</th><th class="sr-only">Actions</th></tr></thead>
              <tbody id="skillsTable">
                @forelse($skills as $skill)
                  <tr>
                    <td><b>{{ $skill->name }}</b><br><span class="xs mu">{{ $skill->description ?: $skill->slug }}</span></td>
                    <td>{{ $skill->category->name }}</td>
                    <td>{{ $skill->users_count }}</td>
                    <td>{{ $skill->listings_count }}</td>
                    <td>
                      <div class="actions">
                        <button class="b sm" type="button" aria-label="Edit {{ $skill->name }}" data-edit-skill="{{ $skill->id }}"><i class="fa-solid fa-pen"></i></button>
                        <button class="b sm b-danger" type="button" aria-label="Delete {{ $skill->name }}" data-delete-skill="{{ $skill->id }}" @disabled($skill->listings_count)><i class="fa-solid fa-trash"></i></button>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="mu">No skills found.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <nav id="skillsPagination" class="cluster mt" aria-label="Skills pagination">
            {{ $skills->links() }}
          </nav>
          <div class="sb-skill-ticket__perforation" aria-hidden="true"><span></span></div>
        </div>
        <div class="sb-skill-ticket__stub" aria-hidden="true">
          <div class="sb-skill-ticket__barcode">
            <span class="sb-skill-ticket__bars"></span>
            <span class="sb-skill-ticket__serial">SB-SKILLS-{{ $skills->currentPage() }}</span>
          </div>
          <div class="sb-skill-ticket__admit">
            <span>CATALOG</span>
            <strong id="skillsTicketTotal">{{ $skills->total() }}</strong>
          </div>
        </div>
      </section>

      <form id="skillForm" class="panel stack sb-skill-ticket" data-skill-id="{{ $editing?->id ?? '' }}" novalidate>
        <div class="sb-skill-ticket__main stack">
          <div class="panel-head sb-skill-ticket__head"><h3 id="skillFormHeading"><i class="fa-solid {{ $editing ? 'fa-pen' : 'fa-plus' }}"></i> {{ $editing ? 'Edit skill' : 'New skill' }}</h3></div>
          <div class="field">
            <label for="skillCategoryId">Category <span class="req">*</span></label>
            <select id="skillCategoryId" name="category_id" class="inp" required>
              <option value="">Choose…</option>
              @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $editing?->category_id) === (string) $category->id)>{{ $category->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label for="skillName">Name <span class="req">*</span></label>
            <input id="skillName" name="name" value="{{ old('name', $editing?->name) }}" required maxlength="100" class="inp">
          </div>
          <div class="field">
            <label for="skillDescription">Description</label>
            <textarea id="skillDescription" name="description" rows="3" maxlength="1000" class="inp">{{ old('description', $editing?->description) }}</textarea>
          </div>
          <div class="form-actions">
            <button class="b" type="button" id="cancelSkillEdit" @if(!$editing) hidden @endif>Cancel edit</button>
            <button class="b by" type="submit" id="saveSkillButton">{{ $editing ? 'Save changes' : 'Create skill' }}</button>
          </div>
          <div class="sb-skill-ticket__perforation" aria-hidden="true"><span></span></div>
        </div>
        <div class="sb-skill-ticket__stub" aria-hidden="true">
          <div class="sb-skill-ticket__barcode">
            <span class="sb-skill-ticket__bars"></span>
            <span class="sb-skill-ticket__serial">SB-ADMIN-FORM</span>
          </div>
          <div class="sb-skill-ticket__admit">
            <span>SKILL</span>
            <strong>01</strong>
          </div>
        </div>
      </form>
    </div>
  </div>

  @push('scripts')
    <script src="{{ asset('js/admin/skills.js') }}"></script>
  @endpush
@endsection
