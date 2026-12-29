@auth
<!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links: sidebar expand/collapse toggle -->
        <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button" title="Toggle sidebar"><i class="fas fa-bars"></i></a>
        </li>
        </ul>

         <ul class="navbar-nav mx-auto">
            <li class="nav-item">
                <span class="nav-link">
                   <h3 class="text-primary">{{ Auth::user()->school->name ?? 'No School Assigned' }}</h3>
                </span>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
        <li class="nav-item">
            <a class="nav-link" href="#" role="button" data-theme-toggle onclick="toggleTheme(); return false;" aria-label="Switch to dark mode" title="Switch to dark mode">
            <i class="fas fa-moon" data-theme-icon aria-hidden="true"></i>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-widget="fullscreen" href="#" role="button">
            <i class="fas fa-expand-arrows-alt"></i>
            </a>
        </li>



        </ul>
    </nav>
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand corner: E-School label (not a link) -->
    <div class="brand-link d-flex align-items-center">
      <i class="fas fa-graduation-cap"></i>
      <span class="brand-text font-weight-light">E-School</span>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
            <!-- Dashboard -->
            {{-- The routes are implemented using a helper functions (app/helpers) to direct users to their respective dashboards --}}
            <li class="nav-item">
                <a href="{{ Auth::user()->user_type === 'admin' ? route('admin.dashboard') : route('dashboard') }}"
                class="nav-link {{ request()->routeIs('admin.dashboard', 'dashboard') ? 'active' : '' }}">

                    <i class="nav-icon fas fa-tachometer-alt"></i>
                    <p>{{ dashboardLabel() }}</p>
                </a>
            </li>

            <!-- Teachers -->
            @if (Auth::user()->user_type=='admin')
            <li class="nav-item">
                <a href="{{ route('teachers.index') }}" class="nav-link {{ request()->routeIs('teachers.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-chalkboard-teacher"></i>
                    <p>Teachers</p>
                </a>
            </li>
            @endif

            {{-- seretaries --}}
            @if (Auth::user()->user_type=='admin')
            <li class="nav-item">
                <a href="{{ route('secretaries.index') }}" class="nav-link {{ request()->routeIs('secretaries.*') ? 'active' : '' }}">
                    <i class="nav-icon fas  fa-user-tie"></i>
                    <p>Secretaries</p>
                </a>
            </li>
            @endif

            <!-- Pupils -->
            <li class="nav-item">
                <a href="{{ route('pupils.index') }}" class="nav-link {{ request()->routeIs('pupils.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user-graduate"></i>
                    <p>Pupils</p>
                </a>
            </li>

            <!-- Parents -->
            <li class="nav-item">
                <a href="{{ route('parents.index') }}" class="nav-link {{ request()->routeIs('parents.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-users"></i>
                    <p>Parents</p>
                </a>
            </li>

            <!-- Attendance (admin oversight) -->
            @if (Auth::user()->user_type === 'admin')
            <li class="nav-item">
                <a href="{{ route('admin.attendance.index') }}" class="nav-link {{ request()->routeIs('admin.attendance.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-clipboard-check"></i>
                    <p>Attendance</p>
                </a>
            </li>
            <!-- Fees parents paid online, held and sent on by E-School -->
            <li class="nav-item">
                <a href="{{ route('reconciliation.index') }}" class="nav-link {{ request()->routeIs('reconciliation.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-mobile-alt"></i>
                    <p>Online payments</p>
                </a>
            </li>
            @endif

            <!-- Financials -->
            @if (Auth::user()->user_type === 'admin' || Auth::user()->user_type === 'secretary')
                <!-- expenses -->
                <li class="nav-item">
                    <a href="{{ route('expenses.index') }}" class="nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-money-bill-wave"></i>
                        <p>Expenses</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('incomes.index') }}" class="nav-link {{ request()->routeIs('incomes.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-chart-line"></i>
                        <p>Incomes</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('inventory.index') }}" class="nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-warehouse"></i>
                        <p>
                            Inventory
                        </p>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('payments.*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-dollar-sign"></i>
                        <p>
                            Fee Collection
                            <i class="fas fa-angle-left right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('payments.index') }}" class="nav-link {{ request()->routeIs('payments.index') ? 'active' : '' }}">
                                <i class="far fa-circle nav-icon"></i>
                                <p>Fee Collections</p>
                            </a>
                        </li>
                    </ul>
                </li>
            @endif

            <!-- Academics -->
            <li class="nav-item {{ request()->routeIs('subjects.*', 'classes.*') ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->routeIs('subjects.*', 'classes.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-book"></i>
                    <p>
                        Academics
                        <i class="fas fa-angle-left right"></i>
                    </p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item">
                        <a href="{{ route('subjects.index') }}" class="nav-link {{ request()->routeIs('subjects.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Subjects</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('classes.index') }}" class="nav-link {{ request()->routeIs('classes.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Classes</p>
                        </a>
                    </li>
                    @if (Auth::user()->user_type === 'admin')
                    <li class="nav-item">
                        <a href="{{ route('timetable.index') }}" class="nav-link {{ request()->routeIs('timetable.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Timetable</p>
                        </a>
                    </li>
                    @endif
                </ul>
            </li>

            <!-- Timetable (secretaries browse class timetables read-only) -->
            @if (Auth::user()->user_type === 'secretary')
            <li class="nav-item">
                <a href="{{ route('timetable.classes') }}" class="nav-link {{ request()->routeIs('timetable.classes', 'timetable.class.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-calendar-alt"></i>
                    <p>Class Timetables</p>
                </a>
            </li>
            @endif

            <!-- Timetable (teachers read their own published week) -->
            @if (Auth::user()->user_type === 'teacher')
            <li class="nav-item">
                <a href="{{ route('timetable.mine') }}" class="nav-link {{ request()->routeIs('timetable.mine') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-calendar-alt"></i>
                    <p>My Timetable</p>
                </a>
            </li>
            @endif

            <!-- Examinations -->
            @php $markScheduleActive = in_array(Auth::user()->user_type, ['teacher', 'admin', 'secretary'], true) && request()->routeIs('markSchedule.*'); @endphp
            <li class="nav-item {{ request()->routeIs('examResults.*', 'assessments.*') || $markScheduleActive ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->routeIs('examResults.*', 'assessments.*') || $markScheduleActive ? 'active' : '' }}">
                    <i class="nav-icon fas fa-clipboard"></i>
                    <p>
                        Examinations
                        <i class="fas fa-angle-left right"></i>
                    </p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item">
                        <a href="{{ route('examResults.index') }}" class="nav-link {{ request()->routeIs('examResults.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Exam Results</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('assessments.index') }}" class="nav-link {{ request()->routeIs('assessments.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Continuous Assessments</p>
                        </a>
                    </li>
                    @if(in_array(Auth::user()->user_type, ['teacher', 'admin', 'secretary'], true))
                    <li class="nav-item">
                        <a href="{{ route('markSchedule.index') }}" class="nav-link {{ request()->routeIs('markSchedule.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Mark Schedule</p>
                        </a>
                    </li>
                    @endif
                </ul>
            </li>

            <!-- settings -->
            @if (Auth::user()->user_type=='admin')
            <li class="nav-item {{ request()->routeIs('schools.*', 'fees.*', 'term-dates.*') ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->routeIs('schools.*', 'fees.*', 'term-dates.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-cog"></i>
                    <p>
                        Settings
                        <i class="fas fa-angle-left right"></i>
                    </p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item">
                        <a href="{{ route('schools.show',Auth::user()->school->id) }}" class="nav-link {{ request()->routeIs('schools.show') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Customize school details</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('fees.index') }}" class="nav-link {{ request()->routeIs('fees.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Fee Structure</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('term-dates.index') }}" class="nav-link {{ request()->routeIs('term-dates.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Term Dates</p>
                        </a>
                    </li>
                </ul>
            </li>
            @endif

            <!-- Communication -->
            {{-- <li class="nav-item">
                <a href="#" class="nav-link">
                    <i class="nav-icon fas fa-envelope"></i>
                    <p>
                        Communication
                        <i class="fas fa-angle-left right"></i>
                    </p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item">
                        <a href="" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Messages</p>
                        </a>
                    </li>
                </ul>
            </li> --}}

            <!-- My Account -->
            <li class="nav-item">
                <a href="{{ route('users.show')}}" class="nav-link {{ request()->routeIs('users.show') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user"></i>
                    <p>My Account</p>
                </a>
            </li>

            <!-- Logout -->
            <li class="nav-item">
                <a href="{{ route('logout') }}" class="nav-link">
                    <i class="nav-icon fas fa-sign-out-alt text-danger"></i>
                    <p class="text-danger">Logout</p>
                </a>
            </li>
        </ul>
    </nav>

      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>
@endauth
