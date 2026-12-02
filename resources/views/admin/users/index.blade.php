@extends('layouts.admin')

@section('title', 'الأعضاء — لوحة إدارة معرض صالح وبابقي')
@section('breadcrumb', 'الأعضاء')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">الصلاحيات</span>
            <h1 class="page-title">الأعضاء</h1>
            <p class="page-sub">إدارة صلاحيات الوصول إلى لوحة الإدارة.</p>
        </div>
    </div>

    <div class="alert alert--info alert--spaced">
        <i class="fas fa-shield-halved" aria-hidden="true"></i>
        <span>لا يمكن إزالة صلاحية المدير عن حسابك الحالي، لضمان عدم فقدان الوصول إلى اللوحة.</span>
    </div>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">قائمة الأعضاء</h2>
            <span class="panel__hint">{{ $users->total() }} عضو</span>
        </div>

        <div class="table-wrap">
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th scope="col">الاسم</th>
                        <th scope="col">البريد الإلكتروني</th>
                        <th scope="col">الصلاحية</th>
                        <th scope="col">الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td class="cell-main">
                                <div class="cell-inline">
                                    <span class="user-pill__avatar" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                                    <div>
                                        <div class="cell-title">{{ $user->name }}</div>
                                        @if($user->id === auth()->id())
                                            <div class="cell-muted">أنت</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td data-label="البريد"><span class="cell-muted" dir="ltr">{{ $user->email }}</span></td>
                            <td data-label="الصلاحية">
                                @if($user->isAdmin())
                                    <span class="badge badge--gold"><i class="fas fa-crown" aria-hidden="true"></i> مدير</span>
                                @else
                                    <span class="badge"><i class="fas fa-user" aria-hidden="true"></i> عضو</span>
                                @endif
                            </td>
                            <td class="cell-actions-cell">
                                @if($user->id === auth()->id())
                                    <button type="button" class="btn btn--outline btn--sm" disabled title="حسابك محمي">
                                        <i class="fas fa-lock" aria-hidden="true"></i> محمي
                                    </button>
                                @else
                                    <form action="{{ route('admin.users.toggleRole', $user) }}" method="POST"
                                          onsubmit="return confirm('هل تريد تغيير صلاحية «{{ $user->name }}»؟');">
                                        @csrf
                                        @method('PUT')
                                        @if($user->isAdmin())
                                            <button type="submit" class="btn btn--danger btn--sm">
                                                <i class="fas fa-user-minus" aria-hidden="true"></i> إزالة الإدارة
                                            </button>
                                        @else
                                            <button type="submit" class="btn btn--outline btn--sm">
                                                <i class="fas fa-user-plus" aria-hidden="true"></i> تعيين مديراً
                                            </button>
                                        @endif
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="panel__foot">
            {{ $users->links('partials.pagination') }}
        </div>
    </section>
@endsection
