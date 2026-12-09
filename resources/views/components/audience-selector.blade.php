@props([
    'departments' => collect(),
    'roles' => [],
    'staff' => collect(),
    'scope' => 'all',
    'selectedDepartments' => [],
    'selectedRoles' => [],
    'selectedStaff' => [],
    'legend' => 'Share With (Target Audience) *',
])

@php
    $currentScope = old('share_scope', $scope);
    $deptIds = array_map('intval', old('department_ids', $selectedDepartments));
    $roleKeys = old('roles', $selectedRoles);
    $staffIds = array_map('intval', old('staff_ids', $selectedStaff));

    $openDepts = count($deptIds) > 0;
    $openRoles = count($roleKeys) > 0;
    $openStaff = count($staffIds) > 0;
@endphp

<fieldset class="aud-box" data-audience-widget>
    <legend class="form-label">{{ $legend }}</legend>

    <div class="aud-scope-grid">
        <label class="aud-scope-card">
            <input type="radio" name="share_scope" value="all" data-aud-scope {{ $currentScope === 'all' ? 'checked' : '' }}>
            <span>
                <strong>Everyone (Company-Wide)</strong>
                <small>Visible to all employees across the intranet</small>
            </span>
        </label>

        <label class="aud-scope-card">
            <input type="radio" name="share_scope" value="targeted" data-aud-scope {{ $currentScope === 'targeted' ? 'checked' : '' }}>
            <span>
                <strong>Specific Groups or People</strong>
                <small>Choose departments, roles, or individual staff</small>
            </span>
        </label>
    </div>

    <div class="aud-targeted-panel" data-aud-targeted {{ $currentScope === 'targeted' ? '' : 'hidden' }}>
        <p class="aud-hint">Check any section below to open its selector:</p>

        {{-- Section Toggle 1: Departments --}}
        <div class="aud-section">
            <label class="aud-section-toggle">
                <input type="checkbox" data-aud-section-toggle="departments" {{ $openDepts ? 'checked' : '' }}>
                <span><strong>Specific Departments</strong> <small>(Click to select departments)</small></span>
            </label>
            <div class="aud-section-body" data-aud-section-body="departments" {{ $openDepts ? '' : 'hidden' }}>
                <div class="aud-check-grid">
                    @foreach ($departments as $dept)
                        <label class="aud-check-pill">
                            <input type="checkbox" name="department_ids[]" value="{{ $dept->id }}" {{ in_array((int) $dept->id, $deptIds, true) ? 'checked' : '' }}>
                            <span>{{ $dept->name }} ({{ $dept->code }})</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Section Toggle 2: Roles --}}
        <div class="aud-section">
            <label class="aud-section-toggle">
                <input type="checkbox" data-aud-section-toggle="roles" {{ $openRoles ? 'checked' : '' }}>
                <span><strong>Specific Roles</strong> <small>(Click to select roles)</small></span>
            </label>
            <div class="aud-section-body" data-aud-section-body="roles" {{ $openRoles ? '' : 'hidden' }}>
                <div class="aud-check-grid">
                    @foreach ($roles as $roleKey => $roleLabel)
                        <label class="aud-check-pill">
                            <input type="checkbox" name="roles[]" value="{{ $roleKey }}" {{ in_array($roleKey, $roleKeys, true) ? 'checked' : '' }}>
                            <span>{{ $roleLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Section Toggle 3: Specific Staff --}}
        <div class="aud-section">
            <label class="aud-section-toggle">
                <input type="checkbox" data-aud-section-toggle="staff" {{ $openStaff ? 'checked' : '' }}>
                <span><strong>Specific Staff Members</strong> <small>(Click to select people)</small></span>
            </label>
            <div class="aud-section-body" data-aud-section-body="staff" {{ $openStaff ? '' : 'hidden' }}>
                <div class="aud-staff-search-row">
                    <input type="search" class="form-control aud-staff-search" data-aud-staff-search placeholder="Filter staff by name or job title...">
                </div>
                <div class="aud-staff-grid">
                    @foreach ($staff as $person)
                        <label class="aud-check-pill" data-aud-staff-item="{{ strtolower($person->name . ' ' . ($person->job_title ?? '')) }}">
                            <input type="checkbox" name="staff_ids[]" value="{{ $person->id }}" {{ in_array((int) $person->id, $staffIds, true) ? 'checked' : '' }}>
                            <span>{{ $person->name }} <small>({{ $person->job_title }})</small></span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <span class="form-error" data-aud-error>@error('share_scope') {{ $message }} @enderror</span>
</fieldset>

