@props(['url'])
<tr>
<td class="header">
{{-- Always the wordmark. Laravel's component swaps in its own logo whenever
     the app name happens to be "Laravel", which is not wanted here. --}}
<a href="{{ $url }}" style="display: inline-block;">{!! $slot !!}</a>
</td>
</tr>
