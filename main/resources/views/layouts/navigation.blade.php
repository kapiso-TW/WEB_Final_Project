<nav aria-label="系統選單" class="nav flex-column gap-1">
    @foreach (['personalinfo' => '個人資料', 'matchrec' => '比賽紀錄', 'tacticalboard' => '戰術板', 'trainingmenu' => '訓練菜單'] as $page => $label)
        <a href="{{ route($page) }}" class="nav-link rounded" @if (request()->routeIs($page)) aria-current="page" @endif>
            {{ $label }}
        </a>
    @endforeach
</nav>
