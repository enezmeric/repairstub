{{-- Two steps without JavaScript: open, then confirm. --}}
<details class="delete">
    <summary>{{ __('admin.delete') }}</summary>
    <form method="post" action="{{ $action }}">
        @csrf @method('delete')
        <p>{{ __('admin.delete_sure') }}</p>
        <button class="button is-danger">{{ __('admin.delete_yes') }}</button>
    </form>
</details>
