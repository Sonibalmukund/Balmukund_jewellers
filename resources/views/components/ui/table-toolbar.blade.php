@props(['action', 'placeholder' => 'Search records...', 'value' => ''])

<form method="GET" action="{{ $action }}" class="table-toolbar" role="search">
    <label class="visually-hidden" for="table-search-{{ md5($action) }}">Search</label>
    <div class="input-group">
        <span class="input-group-text" aria-hidden="true">⌕</span>
        <input id="table-search-{{ md5($action) }}" class="form-control" type="search" name="search"
               value="{{ $value }}" placeholder="{{ $placeholder }}">
        <button class="btn btn-gold" type="submit">Search</button>
    </div>
</form>
