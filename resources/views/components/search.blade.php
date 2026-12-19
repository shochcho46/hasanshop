
<div class="d-flex flex-column">
    <label for="search" class="form-label mb-1">{{ __('admin::components.search') }} </label>
    <div class="input-group">
        <input type="text" name="search" id="search" class="form-control" placeholder="{{ __('admin::components.search_placeholder') }}" value="{{ request('search') }}">
        <button type="submit" class="btn btn-primary">{{ __('admin::components.search') }}</button>
    </div>
</div>
