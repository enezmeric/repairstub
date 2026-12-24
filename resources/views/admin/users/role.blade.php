<div class="field">
    <label for="role">{{ __('admin.account_role') }}</label>
    <select id="role" name="role">
        @foreach (App\Models\User::ROLES as $role)
            <option value="{{ $role }}" @selected(old('role', $current) === $role)>{{ __("admin.roles.{$role}") }}</option>
        @endforeach
    </select>
    @error('role')<p class="error">{{ $message }}</p>@enderror
</div>
