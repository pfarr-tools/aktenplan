<ul class="tree">
    @foreach($nodes as $node)
        <li>
            @if(count($node['children']) > 0)
                <span class="tree-toggle" aria-hidden="true">▸</span>
            @endif
            <a href="{{ $node['url'] }}">{{ $node['sign'] }} {{ $node['title'] }}</a>
            @if(count($node['children']) > 0)
                @include('aktenplan.tree', ['nodes' => $node['children']])
            @endif
        </li>
    @endforeach
</ul>
