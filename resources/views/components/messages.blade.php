@if(session('success'))
    <div role="status" class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 p-4 font-semibold text-emerald-800">{{ session('success') }}</div>
@endif
@if(session('error') || $errors->any())
    <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 text-rose-800 p-4">
        @if(session('error')) <p>{{ session('error') }}</p> @endif
        @foreach($errors->all() as $error) <p>{{ $error }}</p> @endforeach
    </div>
@endif
