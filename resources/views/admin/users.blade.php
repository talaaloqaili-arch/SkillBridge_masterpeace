@extends('layouts.dashboard')

@section('eyebrow', 'Administration')
@section('title', 'Manage Users')
@section('subtitle', 'Change roles, suspend or delete accounts.')

@section('content')
<div id="userManager" data-api-url="{{ url('/api/users') }}" data-current-page="{{ $users->currentPage() }}">
  <div id="usersMessage" class="flash" role="status" aria-live="polite" hidden></div>

  <div class="cols-wide user-management-layout">
    <section class="panel" aria-labelledby="usersHeading">
      <div class="panel-head">
        <h3 id="usersHeading"><i class="fa-solid fa-users"></i> Community members</h3>
        <span id="usersCount" class="small mu">{{ $users->total() }} users</span>
      </div>

      <form class="toolbar" id="userFilters" role="search" data-no-loading>
        <label class="sr-only" for="q">Search users</label>
        <input id="q" class="inp" value="{{ $filters['q'] ?? '' }}" placeholder="Search by name or e-mail...">

        <select id="roleFilter" class="inp" aria-label="Role">
          <option value="">All roles</option>
          <option value="student" @selected(($filters['role'] ?? '') === 'student')>Students</option>
          <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Admins</option>
        </select>

        <select id="statusFilter" class="inp" aria-label="Status">
          <option value="">Any status</option>
          <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
          <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Suspended</option>
        </select>

        <button class="b by" type="submit">Filter</button>
      </form>

      <div class="table-wrap users-table-wrap">
        <table class="table users-table">
          <thead>
            <tr>
              <th>User</th>
              <th>Role</th>
              <th>Status</th>
              <th>Listings</th>
              <th>Exchanges</th>
              <th>Joined</th>
              <th scope="col">Actions</th>
            </tr>
          </thead>
          <tbody id="usersTable">
            @forelse($users as $user)
              <tr>
                <td data-label="User"><b>{{ $user->name }}</b><br><span class="xs mu">{{ $user->email }}</span></td>
                <td data-label="Role"><x-badge :status="$user->role" /></td>
                <td data-label="Status"><x-badge :status="$user->is_active ? 'active' : 'suspended'" /></td>
                <td data-label="Listings">{{ $user->listings_count }}</td>
                <td data-label="Exchanges">{{ $user->sent_exchanges_count + $user->received_exchanges_count }}</td>
                <td data-label="Joined">{{ $user->created_at->format('M j, Y') }}</td>
                <td class="user-actions-cell" data-label="Actions">
                  @unless($user->is(auth()->user()))
                    <div class="actions user-actions">
                      <button class="b sm icon-action" type="button" aria-label="Edit {{ $user->name }}" title="Edit {{ $user->name }}" data-edit-user="{{ $user->id }}"><i class="fa-solid fa-pen"></i></button>
                      <button class="b sm icon-action" type="button" aria-label="{{ $user->is_active ? 'Suspend' : 'Activate' }} {{ $user->name }}" title="{{ $user->is_active ? 'Suspend' : 'Activate' }} {{ $user->name }}" data-toggle-user="{{ $user->id }}"><i class="fa-solid {{ $user->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i></button>
                      <button class="b sm icon-action" type="button" aria-label="{{ $user->role === 'admin' ? 'Make student' : 'Make admin' }} {{ $user->name }}" title="{{ $user->role === 'admin' ? 'Make student' : 'Make admin' }} {{ $user->name }}" data-role-user="{{ $user->id }}"><i class="fa-solid fa-user-shield"></i></button>
                      <button class="b sm b-danger icon-action" type="button" aria-label="Delete {{ $user->name }}" title="Delete {{ $user->name }}" data-delete-user="{{ $user->id }}"><i class="fa-solid fa-trash"></i></button>
                    </div>
                  @endunless
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="mu">No users found.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <nav id="usersPagination" class="cluster mt" aria-label="Users pagination">
        {{ $users->links() }}
      </nav>
    </section>

    <form id="createUserForm" class="panel stack" novalidate>
      <div class="panel-head"><h3><i class="fa-solid fa-user-plus"></i> Add a user</h3></div>
      <div class="field">
        <label for="newUserName">Full name <span class="req">*</span></label>
        <input id="newUserName" name="name" class="inp" required maxlength="255" autocomplete="name">
      </div>
      <div class="field">
        <label for="newUserEmail">Email <span class="req">*</span></label>
        <input id="newUserEmail" name="email" class="inp" type="email" required maxlength="255" autocomplete="email">
      </div>
      <div class="field">
        <label for="newUserPassword">Temporary password <span class="req">*</span></label>
        <input id="newUserPassword" name="password" class="inp" type="password" required minlength="8" autocomplete="new-password">
      </div>
      <div class="field">
        <label for="newUserRole">Role</label>
        <select id="newUserRole" name="role" class="inp">
          <option value="student">Student</option>
          <option value="admin">Administrator</option>
        </select>
      </div>
      <div class="field">
        <label for="newUserStatus">Account status</label>
        <select id="newUserStatus" name="is_active" class="inp">
          <option value="true">Active</option>
          <option value="false">Suspended</option>
        </select>
      </div>
      <div class="form-actions"><button class="b by" type="submit"><i class="fa-solid fa-plus"></i> Create user</button></div>
    </form>
  </div>
</div>

<dialog id="userEditDialog">
  <form id="editUserForm" class="panel stack">
    <div class="panel-head"><h3>Edit user</h3></div>
    <div class="field">
      <label for="editUserName">Full name</label>
      <input id="editUserName" name="name" class="inp" required maxlength="255">
    </div>
    <div class="field">
      <label for="editUserEmail">Email</label>
      <input id="editUserEmail" name="email" class="inp" type="email" required maxlength="255">
    </div>
    <div class="field">
      <label for="editUserRole">Role</label>
      <select id="editUserRole" name="role" class="inp">
        <option value="student">Student</option>
        <option value="admin">Administrator</option>
      </select>
    </div>
    <div class="field">
      <label for="editUserStatus">Account status</label>
      <select id="editUserStatus" name="is_active" class="inp">
        <option value="true">Active</option>
        <option value="false">Suspended</option>
      </select>
    </div>
    <div class="form-actions">
      <button class="b" type="button" id="cancelUserEdit">Cancel</button>
      <button class="b by" type="submit">Save changes</button>
    </div>
  </form>
</dialog>

@push('scripts')
  <script src="{{ asset('js/admin/user.js') }}"></script>
@endpush
@endsection