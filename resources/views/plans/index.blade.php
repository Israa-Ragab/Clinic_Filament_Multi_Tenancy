<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>خطط الاشتراك | نظام العيادات</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Tajawal', sans-serif; background-color: #fcfcfd; }
        .pro-card { border: 1px solid #eaecf0; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .pro-card:hover { border-color: #d0d5dd; box-shadow: 0 12px 16px -4px rgba(16, 24, 40, 0.08); }
        .btn-primary { background-color: #101828; color: white; transition: background 0.2s; }
        .btn-primary:hover { background-color: #1d2939; }
        .custom-radio:checked + div { border-color: #101828; background-color: #f9fafb; ring: 2px; ring-color: #101828; }
    </style>
</head>
<body class="text-slate-900 leading-relaxed">

    <nav class="bg-white border-b border-gray-100 sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-6 py-3.5 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-slate-900 rounded-md flex items-center justify-center text-white font-bold text-sm">C</div>
                <span class="font-bold text-slate-800 tracking-tight text-base">إدارة العيادة</span>
            </div>
            <form action="{{ route('manual.logout') }}" method="POST">
                @csrf
                <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-slate-800 flex items-center gap-2 border border-gray-200 px-3 py-1.5 rounded-md transition-all">
                    <span>خروج </span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7" /></svg>
                </button>
            </form>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto px-6 py-10">
        
        @if(session('error'))
            <div class="mb-6 p-4 bg-red-50 border-r-4 border-red-500 text-red-700 text-sm font-bold rounded shadow-sm">
                {{ session('error') }}
            </div>
        @endif

        @if(auth()->user()->hasRole('admin') && !auth()->user()->subscriptions()->where('status', 'active')->where('end_date', '>', now())->exists())
        <div class="mb-12 flex items-center gap-3 bg-slate-50 border border-slate-200 p-4 rounded-lg">
            <div class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></div>
            <p class="text-[13px] font-medium text-slate-600">اشتراكك الحالي غير نشط. يرجى اختيار باقة أدناه لاستعادة كامل صلاحيات النظام.</p>
        </div>
        @endif

        <div class="text-center mb-10">
            <h2 class="text-3xl font-bold text-slate-900 tracking-tight mb-3">خطط تناسب طموح عيادتك</h2>
            <p class="text-slate-500 text-sm max-w-lg mx-auto leading-relaxed">باقات مرنة صُممت خصيصاً لتلبية احتياجات الأطباء، اختر ما يناسبك وابدأ العمل الآن.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach($plans as $plan)
                <div class="pro-card bg-white rounded-2xl flex flex-col h-full overflow-hidden">
                    <div class="p-8 border-b border-gray-50 flex-grow">
                        <div class="flex justify-between items-start mb-6">
                            <div>
                                <h3 class="text-base font-bold text-slate-900 mb-1">{{ $plan->name }}</h3>
                                <p class="text-xs text-slate-400 font-medium">{{ $plan->description }}</p>
                            </div>
                            @if($loop->iteration == 2) 
                            <span class="bg-slate-100 text-slate-700 text-[10px] font-bold px-2 py-1 rounded-md border border-slate-200 tracking-tighter">الأكثر طلباً</span>
                            @endif
                        </div>

                        <div class="mb-8">
                            <span class="text-4xl font-bold text-slate-900 tracking-tighter">{{ number_format($plan->price) }}</span>
                            <span class="text-sm font-semibold text-slate-400 mr-1">ج.م</span>
                        </div>

                        <ul class="space-y-4">
                            <li class="flex items-center gap-3 text-xs font-medium text-slate-600">
                                <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                <span>صلاحية {{ $plan->duration_days }} يوم</span>
                            </li>
                            <li class="flex items-center gap-3 text-xs font-medium text-slate-600">
                                <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                <span>دعم فني وتحديثات مستمرة</span>
                            </li>
                        </ul>
                    </div>

                    <div class="p-8 bg-gray-50/50">
                        <form action="{{ route('subscribe.post', $plan->id) }}" method="POST" id="form_{{ $plan->id }}">
                            @csrf
                            <div class="mb-5">
                                <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-4">طريقة الدفع</span>
                                <div class="flex gap-3">
                                    <label class="flex-1 cursor-pointer">
                                        <input type="radio" name="payment_method" value="card" checked 
                                               class="custom-radio hidden" 
                                               onchange="toggleWallet('{{ $plan->id }}', false)">
                                        <div class="py-2.5 px-2 text-center border border-gray-200 rounded-lg text-[13px] font-bold text-slate-600 transition-all hover:bg-white shadow-sm bg-white">بطاقة</div>
                                    </label>
                                    <label class="flex-1 cursor-pointer">
                                        <input type="radio" name="payment_method" value="wallet" 
                                               class="custom-radio hidden" 
                                               onchange="toggleWallet('{{ $plan->id }}', true)">
                                        <div class="py-2.5 px-2 text-center border border-gray-200 rounded-lg text-[13px] font-bold text-slate-600 transition-all hover:bg-white shadow-sm bg-white">محفظة</div>
                                    </label>
                                </div>
                            </div>

                            <div id="wallet_box_{{ $plan->id }}" class="hidden mb-5">
                                <label class="block text-[10px] font-bold text-slate-500 mb-2 mr-1">رقم المحفظة الإلكترونية</label>
                                <input type="text" 
                                       id="wallet_input_{{ $plan->id }}"
                                       name="wallet_number" 
                                       placeholder="01xxxxxxxxx" 
                                       autocomplete="off"
                                       class="w-full text-sm bg-white border border-gray-200 rounded-lg px-4 py-3 outline-none focus:border-slate-900 transition-all shadow-sm">
                            </div>

                            <button type="submit" class="w-full btn-primary py-3.5 rounded-xl font-bold text-sm shadow-sm active:scale-[0.98] transition-all">
                                تفعيل الباقة الآن
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <footer class="mt-20 text-center border-t border-gray-100 pt-10">
            <p class="text-[12px] text-slate-400 font-medium">مدعوم بواسطة Paymob للخدمات المالية الآمنة</p>
        </footer>
    </div>

    <script>
        function toggleWallet(planId, show) {
            const walletBox = document.getElementById('wallet_box_' + planId);
            const walletInput = document.getElementById('wallet_input_' + planId);
            
            if (show) {
                walletBox.classList.remove('hidden');
                walletInput.setAttribute('required', 'required');
                walletInput.focus();
            } else {
                walletBox.classList.add('hidden');
                walletInput.removeAttribute('required');
                walletInput.value = '';
            }
        }
    </script>
</body>
</html>