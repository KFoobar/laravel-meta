@setMeta('description', $value)
@hasMeta('description')
<p data-value="@getMeta('description')">@getMeta('description')</p>
@endhasMeta
@hasMeta('title')
<p>Unexpected title</p>
@endif
@getTag('description')
@getMeta('missing')
