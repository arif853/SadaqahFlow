<aside class="codex-sidebar">
    <div class="logo-gridwrap">
        <a class="codexbrand-logo" href="{{route('dashboard')}}">
           <h2>{{config('app.name')}} <sub class="text-danger font-weight-bold" style="font-size: 11px;">{{ENV('APP_VERSION')}}</sub></h2>
        </a>
        <!-- <a class="codexbrand-logo" href="{{route('dashboard')}}"><img class="img-fluid"
                src="{{asset('')}}assets/images/logo/logo.png" alt="theeme-logo"></a><a class="codex-darklogo"
            href="{{route('dashboard')}}"><img class="img-fluid" src="{{asset('')}}assets/images/logo/dark-logo.png"
                alt="theeme-logo">
        </a> -->
        <div class="sidebar-action"><i data-feather="menu"></i></div>
    </div>
    <div class="icon-logo">
        <a href="{{route('dashboard')}}">
            <!-- <img class="img-fluid" src="{{asset('')}}assets/images/logo/icon-logo.png" alt="theeme-logo"> -->
        </a>
    </div>
    <div class="codex-menuwrapper">
        <ul class="codex-menu custom-scroll" data-simplebar>
            <li class="cdxmenu-title">
                <h5>হোম</h5>
            </li>
            <li class="menu-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <a href="{{route('dashboard')}}">
                    <div class="icon-item"><i data-feather="home"></i></div><span>ড্যাশবোর্ড</span>
                </a>
            </li>

            <li class="cdxmenu-title">
                <h5>অ্যাপ্লিকেশান</h5>
            </li>
            @can('view member')
            <li class="menu-item {{ request()->routeIs('members.*') ? 'active' : '' }}">
                <a href="{{route('members.index')}}">
                    <div class="icon-item">
                        <i data-feather="users"></i>
                    </div>
                    <span>জাকের</span>
                </a>
            </li>
            @endcan
            @canany(['view khedmot', 'view rent', 'view kollyan'])
            <li class="menu-item {{ request()->routeIs('khedmots.*') ? 'active' : '' }}">
                <a href="javascript:void(0);">
                    <div class="icon-item"><i data-feather="message-square"></i></div><span>খেদমত সংগ্রহ</span>
                    <i class="fa fa-angle-down"></i>

                </a>
                <ul class="submenu-list">
                    @can('view khedmot')
                    <li class="{{ request()->routeIs('khedmots.*') ? 'active' : '' }}"><a href="{{route('khedmots.index')}}">খেদমত/মানত</a></li>
                    @endcan
                    @can('view kollyan')
                    <li class="{{ request()->routeIs('khedmots.kolyan.*') ? 'active' : '' }}"><a href="{{ route('khedmots.kolyan.index') }}">কল্যাণ</a></li>
                    @endcan
                    @can('view rent')
                    <li class="{{ request()->routeIs('khedmots.rent.*') ? 'active' : '' }}"><a href="{{ route('khedmots.rent.index') }}">ভাড়া</a></li>
                    @endcan
                </ul>
            </li>
            @endcan
            @can('view fund-collection')
            <li class="menu-item {{ request()->routeIs('fund.*') ? 'active' : '' }}">
                <a href="javascript:void(0);">
                    <div class="icon-item"><i data-feather="dollar-sign"></i></div><span>খেদমত লেনদেন</span>
                    <i class="fa fa-angle-down"></i>
                </a>
                <ul class="submenu-list">
                    <li class="{{ request()->routeIs('fund.receive.*') ? 'active' : '' }}"><a href="{{route('fund.receive.index')}}">খেদমত জমা </a></li>
                    @hasanyrole('Super Admin| Admin')
                    <li class="{{ request()->routeIs('fund.pay.*') ? 'active' : '' }}"><a href="{{route('fund.pay.index')}}">খেদমত খরচ </a></li>
                    @endhasanyrole
                </ul>
            </li>
            @endcan
            @can('view user')
            <li class="menu-item {{ request()->routeIs(['users.*', 'roles.*', 'permissions.*']) ? 'active' : '' }}">
                <a href="javascript:void(0);">
                    <div class="icon-item"> <i data-feather="user"></i></div><span>ম্যানেজ ইউজার </span><i
                        class="fa fa-angle-down"></i>
                </a>
                <ul class="submenu-list">
                    @can('view user')
                    <li class="{{ request()->routeIs('users.*') ? 'active' : '' }}"><a href="{{route('users.index')}}">ইউজার'স</a></li>
                    @endcan
                    @can('view role')
                    <li class="{{ request()->routeIs('roles.*') ? 'active' : '' }}"><a href="{{route('roles.index')}}">রোল'স </a></li>
                    @endcan
                    @can('view permission')
                    <li class="{{ request()->routeIs('permissions.*') ? 'active' : '' }}"><a href="{{route('permissions.index')}}">পারমিশন</a></li>
                    @endcan
                </ul>
            </li>
            @endcan

            @can('view setting')
            <li class="menu-item {{ request()->routeIs('program-types.*') ? 'active' : '' }}"><a href="javascript:void(0);">
                    <div class="icon-item"> <i data-feather="user"></i></div><span>সেটিং </span><i
                        class="fa fa-angle-down"></i>
                </a>
                <ul class="submenu-list">
                    @can('view program')
                    <li class="{{ request()->routeIs('program-types.*') ? 'active' : '' }}"><a href="{{route('program-types.index')}}">অনুষ্ঠান ধরন</a></li>
                    @endcan
                </ul>
            </li>
            @endcan

            @canany(['view report', 'view kollyan'])
            <li class="menu-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <a href="javascript:void(0);">
                    <div class="icon-item">
                        <i data-feather="user"></i>
                    </div>
                    <span>রিপোর্টস </span>
                    <i class="fa fa-angle-down"></i>
                </a>
                <ul class="submenu-list">
                    @can('view report')
                    <li class="{{ request()->routeIs('reports.index') ? 'active' : '' }}"><a href="{{ route('reports.index') }}">কর্মী রিপোর্ট</a></li>
                    @endcan
                    @can('view kollyan')
                    <li class="{{ request()->routeIs('reports.kolyan*') ? 'active' : '' }}"><a href="{{ route('reports.kolyan') }}">কল্যাণ রিপোর্ট</a></li>
                    @endcan
                </ul>
            </li>
            @endcan

            @if(auth()->user()->isAdminLevel())
            <li class="menu-item {{ request()->routeIs('sms.balance') ? 'active' : '' }}">
                <a href="{{ route('sms.balance') }}">
                    <div class="icon-item"><i data-feather="bar-chart-2"></i></div>
                    <span>SMS ব্যালেন্স</span>
                </a>
            </li>
            @endif

        </ul>
    </div>
</aside>
