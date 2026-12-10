@extends('layouts.app')

@section('title', 'حسابات الفريق')

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-12">
        <h1 class="text-2xl font-bold">حسابات الفريق</h1>
        <p class="mt-2 text-muted">لجنة الفرز والمشرفون والمحكّمون والإدارة. الدخول برمز البريد مع تطبيق مصادقة إلزامي.</p>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif
        @error('team')
            <p class="mt-4 rounded-xl bg-gold-soft px-4 py-3 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ route('admin.team.store') }}" class="mt-8 grid gap-5 rounded-2xl border border-line bg-white p-6 sm:grid-cols-3">
            @csrf
            <h2 class="text-lg font-bold sm:col-span-3">إضافة حساب</h2>
            <x-text-field name="name" label="الاسم" required />
            <x-text-field name="email" label="البريد الإلكتروني" type="email" :ltr="true" required />
            <div>
                <label for="role" class="block font-medium text-brand">الدور</label>
                <select id="role" name="role" class="mt-2 block min-h-12 w-full rounded-xl border border-line bg-white px-4">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="min-h-12 rounded-xl bg-brand px-7 font-semibold text-white hover:bg-brand-2">إضافة الحساب</button>
            </div>
        </form>

        <ul class="mt-8 space-y-3">
            @foreach ($team as $member)
                <li class="rounded-2xl border border-line bg-white p-5">
                    <form method="POST" action="{{ route('admin.team.update', $member) }}" class="flex flex-wrap items-end gap-4">
                        @csrf
                        <div class="grow">
                            <p class="font-medium">{{ $member->name }} @unless ($member->is_active)<span class="text-sm text-red-700">(معطّل)</span>@endunless</p>
                            <p class="text-sm text-muted" dir="ltr">{{ $member->email }}</p>
                        </div>
                        @if ($member->is(auth()->user()))
                            <p class="text-sm text-muted">{{ $member->role->label() }} · حسابك</p>
                        @else
                            <label class="text-sm">الدور
                                <select name="role" class="mt-1 block min-h-11 rounded-xl border border-line bg-white px-3">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->value }}" @selected($member->role === $role)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-sm">الحالة
                                <select name="active" class="mt-1 block min-h-11 rounded-xl border border-line bg-white px-3">
                                    <option value="1" @selected($member->is_active)>مفعّل</option>
                                    <option value="0" @selected(! $member->is_active)>معطّل</option>
                                </select>
                            </label>
                            <button type="submit" class="min-h-11 rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">حفظ</button>
                        @endif
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
@endsection
