<ul class="tree">
    @foreach($nodes as $node)
        <li>
            <a href="{{ $node['url'] }}">{{ $node['sign'] }} {{ $node['title'] }}</a>
            @if(count($node['children']) > 0)
                @include('aktenplan.tree', ['nodes' => $node['children']])
            @endif
        </li>
    @endforeach
</ul>
