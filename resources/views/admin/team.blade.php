@extends('layouts.app')

@section('title', 'حسابات الفريق')

@section('content')
    <x-page-header title="حسابات الفريق" subtitle="لجنة الفرز والمشرفون والمحكّمون والإدارة. الدخول برمز البريد مع تطبيق مصادقة إلزامي." width="max-w-5xl" />
    <section class="page-body mx-auto max-w-5xl px-5 py-10">
        <x-flash />
        @error('team')
            <p class="mt-4 alert alert-warning text-sm">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ route('admin.team.store') }}" class="mt-8 grid gap-5 panel sm:grid-cols-3">
            @csrf
            <h2 class="panel-title sm:col-span-3">إضافة حساب</h2>
            <x-text-field name="name" label="الاسم" required />
            <x-text-field name="email" label="البريد الإلكتروني" type="email" :ltr="true" required />
            <div>
                <label for="role" class="block font-medium text-brand">الدور</label>
                <select id="role" name="role" class="field mt-2">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="btn btn-primary">إضافة الحساب</button>
            </div>
        </form>

        <ul class="mt-8 space-y-3">
            @foreach ($team as $member)
                <li class="panel">
                    <form method="POST" action="{{ route('admin.team.update', $member) }}" class="flex flex-wrap items-center gap-4">
                        @csrf
                        <div class="flex grow items-center gap-3">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-mist text-brand" aria-hidden="true"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2 font-semibold text-brand">
                                    {{ $member->name }}
                                    @unless ($member->is_active)<span class="badge badge-danger">معطّل</span>@endunless
                                </p>
                                <p class="mt-0.5 text-sm text-muted"><span dir="ltr">{{ $member->email }}</span></p>
                            </div>
                        </div>
                        @if ($member->is(auth()->user()))
                            <p class="flex items-center gap-2"><span class="badge badge-gold">{{ $member->role->label() }}</span><span class="badge badge-brand">حسابك</span></p>
                        @else
                            <label class="text-sm">الدور
                                <select name="role" class="field field-sm mt-1">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->value }}" @selected($member->role === $role)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-sm">الحالة
                                <select name="active" class="field field-sm mt-1">
                                    <option value="1" @selected($member->is_active)>مفعّل</option>
                                    <option value="0" @selected(! $member->is_active)>معطّل</option>
                                </select>
                            </label>
                            <button type="submit" class="btn btn-secondary">حفظ</button>
                        @endif
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
@endsection
