<!DOCTYPE html>
<html lang="ne">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>सन्दकपुर गाउँपालिका प्रगति व्यवस्थापन प्रणाली</title>
    <!-- Official Devanagari Web Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: { 800: '#1B365D', 900: '#132744' },
                        emerald: { 600: '#15803D', 700: '#166534' }
                    },
                    fontFamily: {
                        sans: ['Noto Sans Devanagari', 'Segoe UI', 'Tahoma', 'Arial', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Docx Library CDN for Word Document Export -->
    <script src="https://unpkg.com/docx@8.5.0/build/index.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
    <!-- Custom Styles -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen font-sans flex flex-col">

    <!-- LOGIN SCREEN OVERLAY (Shown when not authenticated) -->
    <div id="loginScreen" class="fixed inset-0 bg-slate-200 z-[9999] flex items-center justify-center p-4">
        <div class="bg-white rounded-md shadow-md max-w-md w-full border border-slate-300 border-t-4 border-t-red-700 p-7 space-y-5">
            <div class="text-center border-b border-slate-200 pb-4 space-y-1">
                <div class="w-12 h-12 bg-navy-800 rounded-md mx-auto flex items-center justify-center mb-2">
                    <i data-lucide="landmark" class="w-7 h-7 text-white"></i>
                </div>
                <div class="text-red-700 font-bold text-xs">नेपाल सरकार</div>
                <h1 class="text-xl font-bold text-navy-800">सन्दकपुर गाउँपालिका</h1>
                <p class="text-xs text-slate-600 font-medium">सन्दकपुर गाउँपालिका प्रगति व्यवस्थापन प्रणाली</p>
            </div>

            <!-- Login Form -->
            <form id="loginForm" onsubmit="handleLoginSubmit(event)" class="space-y-4">
                <div id="loginErrorMsg" class="hidden bg-red-50 border border-red-300 text-red-700 px-3 py-2 rounded text-xs font-semibold"></div>
                
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">युजरनेम (Username)</label>
                    <input type="text" id="loginUsername" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="उदा: admin, edu_user">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">पासवर्ड (Password)</label>
                    <input type="password" id="loginPassword" required autocomplete="current-password" class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="पासवर्ड लेख्नुहोस्">
                </div>

                <button type="submit" class="w-full bg-navy-800 hover:bg-navy-900 text-white font-semibold py-2.5 rounded transition flex justify-center items-center space-x-2 text-sm">
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                    <span>लगइन गर्नुहोस्</span>
                </button>
            </form>
        </div>
    </div>

    <!-- CHANGE PASSWORD MODAL -->
    <div id="passwordModal" class="hidden fixed inset-0 bg-slate-900/50 flex items-center justify-center p-4 z-50 no-print">
        <div class="bg-white rounded-md p-5 max-w-md w-full space-y-4 shadow-lg border border-slate-300">
            <div class="flex justify-between items-center border-b border-slate-200 pb-2.5">
                <h3 class="font-bold text-base text-slate-900">पासवर्ड परिवर्तन गर्नुहोस्</h3>
                <button type="button" onclick="closePasswordModal()" class="text-slate-500 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form onsubmit="handleChangePassword(event)" class="space-y-3.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">हालको पासवर्ड *</label>
                    <input type="password" id="currentPasswordInput" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">नयाँ पासवर्ड (कम्तिमा ६ अक्षर) *</label>
                    <input type="password" id="newPasswordInput" required minlength="6" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">नयाँ पासवर्ड पुनः लेख्नुहोस् *</label>
                    <input type="password" id="confirmPasswordInput" required minlength="6" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end space-x-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closePasswordModal()" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold px-4 py-2 rounded text-sm">रद्द</button>
                    <button type="submit" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm">अद्यावधिक गर्नुहोस्</button>
                </div>
            </form>
        </div>
    </div>

    <!-- FISCAL YEAR POPUP MODAL -->
    <div id="fyModal" class="hidden fixed inset-0 bg-slate-900/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-md p-5 max-w-md w-full space-y-4 shadow-lg border border-slate-300">
            <div class="flex justify-between items-center border-b border-slate-200 pb-2.5">
                <h3 class="font-bold text-base text-slate-900" id="fyModalTitle">नयाँ आर्थिक वर्ष थप्नुहोस्</h3>
                <button type="button" onclick="closeFyModal()" class="text-slate-500 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form onsubmit="handleFySubmit(event)" class="space-y-4">
                <input type="hidden" id="fyEditId">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">आर्थिक वर्षको शीर्षक *</label>
                    <input type="text" id="fyTitleInput" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="उदा: २०८३/०८४">
                </div>
                <div class="flex justify-end space-x-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeFyModal()" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold px-4 py-2 rounded text-sm">रद्द</button>
                    <button type="submit" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm">सुरक्षित गर्नुहोस्</button>
                </div>
            </form>
        </div>
    </div>

    <!-- DYNAMIC PERIOD POPUP MODAL -->
    <div id="periodModal" class="hidden fixed inset-0 bg-slate-900/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-md p-5 max-w-md w-full space-y-4 shadow-lg border border-slate-300">
            <div class="flex justify-between items-center border-b border-slate-200 pb-2.5">
                <h3 class="font-bold text-base text-slate-900" id="periodModalTitle">नयाँ प्रतिवेदन अवधि थप्नुहोस्</h3>
                <button type="button" onclick="closePeriodModal()" class="text-slate-500 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form onsubmit="handlePeriodSubmit(event)" class="space-y-3.5">
                <input type="hidden" id="periodEditId">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">अवधिको शीर्षक *</label>
                    <input type="text" id="periodTitleInput" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="उदा: दोस्रो चौमासिक (मंसिर - फागुन)">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">प्रकार</label>
                    <select id="periodTypeInput" class="w-full border border-slate-300 rounded px-3 py-2 text-sm bg-white">
                        <option value="३ महिने (त्रैमासिक)">३ महिने (त्रैमासिक)</option>
                        <option value="४ महिने (चौमासिक)">४ महिने (चौमासिक)</option>
                        <option value="६ महिने (अर्ध-वार्षिक)">६ महिने (अर्ध-वार्षिक)</option>
                        <option value="१ वर्ष (वार्षिक)">१ वर्ष (वार्षिक)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">प्रविष्टि अन्तिम मिति</label>
                    <input type="text" id="periodDeadlineInput" class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="उदा: २०८३/११/३०">
                </div>
                <div class="flex justify-end space-x-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closePeriodModal()" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold px-4 py-2 rounded text-sm">रद्द</button>
                    <button type="submit" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm">सुरक्षित गर्नुहोस्</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MUNICIPAL BRANCH POPUP MODAL -->
    <div id="branchModal" class="hidden fixed inset-0 bg-slate-900/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-md p-5 max-w-md w-full space-y-4 shadow-lg border border-slate-300">
            <div class="flex justify-between items-center border-b border-slate-200 pb-2.5">
                <h3 class="font-bold text-base text-slate-900" id="branchModalTitle">नयाँ शाखा थप्नुहोस्</h3>
                <button type="button" onclick="closeBranchModal()" class="text-slate-500 hover:text-slate-800"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form onsubmit="handleBranchSubmit(event)" class="space-y-3">
                <input type="hidden" id="branchEditId">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">शाखा कोड *</label>
                    <input type="text" id="branchCodeInput" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="उदा: EDU">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">शाखाको नाम *</label>
                    <input type="text" id="branchNameInput" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="उदा: शिक्षा शाखा">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">शाखा प्रमुख</label>
                    <input type="text" id="branchHeadInput" class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="रामबहादुर श्रेष्ठ">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">फोन</label>
                        <input type="text" id="branchPhoneInput" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">इमेल</label>
                        <input type="email" id="branchEmailInput" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end space-x-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeBranchModal()" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold px-4 py-2 rounded text-sm">रद्द</button>
                    <button type="submit" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm">सुरक्षित गर्नुहोस्</button>
                </div>
            </form>
        </div>
    </div>

    <!-- READ-ONLY SUBMISSION DETAIL VIEW MODAL (For Dashboard Inspection) -->
    <div id="submissionViewModal" class="hidden fixed inset-0 bg-slate-900/50 flex items-center justify-center p-4 z-50 no-print">
        <div class="bg-white rounded-md max-w-4xl w-full max-h-[88vh] flex flex-col shadow-lg border border-slate-300 overflow-hidden">
            <div class="flex justify-between items-start gap-3 p-4 border-b border-slate-200 bg-slate-50">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-bold text-base text-navy-800" id="subViewTitle">प्रगति विवरण</h3>
                        <span id="subViewModeBadge" class="px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-navy-800"></span>
                        <span id="subViewStatusBadge" class="px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800"></span>
                    </div>
                    <p class="text-xs text-slate-600" id="subViewMeta"></p>
                </div>
                <button type="button" onclick="closeSubmissionViewModal()" class="text-slate-500 hover:text-slate-800 p-1 rounded hover:bg-slate-200 transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div id="subViewBody" class="p-5 overflow-y-auto space-y-5 text-sm">
                <!-- Read-only content injected via JS -->
            </div>

            <div class="flex justify-between items-center px-5 py-3 border-t border-slate-200 bg-slate-50">
                <span class="text-xs text-slate-600">यो विवरण हेर्नका लागि मात्र (Read-Only) हो।</span>
                <button type="button" onclick="closeSubmissionViewModal()" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-1.5 rounded text-sm">
                    बन्द गर्नुहोस्
                </button>
            </div>
        </div>
    </div>

    <!-- TOP NAVBAR HEADER (Classic Nepal Government Style) -->
    <header class="bg-navy-800 text-white border-t-4 border-t-red-700 px-5 py-2.5 border-b border-navy-900 flex flex-wrap items-center justify-between gap-3 z-40 no-print">
        <div class="flex items-center space-x-3">
            <div class="bg-red-700 p-2 rounded flex items-center justify-center flex-shrink-0">
                <i data-lucide="landmark" class="w-6 h-6 text-white"></i>
            </div>
            <div>
                <h1 class="text-lg font-bold leading-snug">सन्दकपुर गाउँपालिका</h1>
                <p class="text-xs text-slate-200">सन्दकपुर गाउँपालिका प्रगति व्यवस्थापन प्रणाली</p>
            </div>
        </div>

        <div class="flex items-center space-x-3">
            <!-- Active Fiscal Year Badge -->
            <div class="bg-navy-900 border border-slate-600 px-3 py-1 rounded text-xs font-medium text-slate-100">
                <span id="headerActiveFy">आ.व.: २०८३/०८४</span>
            </div>

            <!-- Notifications Bell -->
            <div class="relative">
                <button id="alertBellBtn" class="bg-navy-900 hover:bg-slate-800 border border-slate-600 text-white p-1.5 rounded flex items-center space-x-1 transition">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                    <span id="unreadAlertBadge" class="bg-red-600 text-white text-xs px-1.5 py-0.5 rounded font-bold hidden">0</span>
                </button>
                <div id="alertDropdown" class="hidden absolute right-0 top-10 w-80 bg-white text-slate-800 rounded-md shadow-lg border border-slate-300 z-50 p-3">
                    <div class="font-bold text-sm border-b border-slate-200 pb-2 mb-2 flex justify-between items-center">
                        <span>सूचना तथा निर्देशिकाहरू</span>
                    </div>
                    <div id="alertDropdownList" class="max-h-60 overflow-y-auto space-y-2">
                        <!-- Alert items injected via JS AJAX -->
                    </div>
                </div>
            </div>

            <!-- Current Logged In User Profile & Logout -->
            <div class="flex items-center space-x-2 bg-navy-900 px-3 py-1.5 rounded border border-slate-600">
                <div class="text-right">
                    <div id="currentUserLabel" class="text-xs font-semibold text-white">प्रशासक (Admin)</div>
                    <div id="currentUserSub" class="text-[11px] text-slate-300">मुख्य नियन्त्रण</div>
                </div>
                <button type="button" onclick="openPasswordModal()" title="पासवर्ड परिवर्तन" class="bg-slate-700 hover:bg-slate-600 text-white p-1.5 rounded transition">
                    <i data-lucide="key-round" class="w-4 h-4"></i>
                </button>
                <button type="button" onclick="handleLogout()" title="लगआउट (Logout)" class="bg-red-700 hover:bg-red-800 text-white p-1.5 rounded transition">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- MAIN WRAPPER (SIDEBAR + CONTENT) -->
    <div class="flex flex-1 overflow-hidden">

        <!-- SIDEBAR NAVIGATION -->
        <aside class="w-60 bg-white border-r border-slate-300 py-4 px-2.5 space-y-2 flex-shrink-0 no-print">
            <div class="text-xs font-bold text-slate-500 px-3 pb-1 border-b border-slate-200" id="sidebarRoleLabel">प्रशासकीय नियन्त्रण</div>

            <!-- Admin Nav Buttons -->
            <div id="adminNavGroup" class="space-y-0.5">
                <button onclick="switchTab('dashboard')" class="nav-btn w-full flex items-center text-left space-x-2.5 px-3 py-2 rounded-r text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-navy-800 transition active" data-tab="dashboard">
                    <i data-lucide="layout-dashboard" class="w-4 h-4 flex-shrink-0"></i>
                    <span>मुख्य ड्यासबोर्ड</span>
                </button>
                <button onclick="switchTab('consolidated')" class="nav-btn w-full flex items-center text-left space-x-2.5 px-3 py-2 rounded-r text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-navy-800 transition" data-tab="consolidated">
                    <i data-lucide="file-text" class="w-4 h-4 flex-shrink-0"></i>
                    <span>एकीकृत प्रतिवेदन र एक्सपोर्ट</span>
                </button>
                <button onclick="switchTab('branches')" class="nav-btn w-full flex items-center text-left space-x-2.5 px-3 py-2 rounded-r text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-navy-800 transition" data-tab="branches">
                    <i data-lucide="building" class="w-4 h-4 flex-shrink-0"></i>
                    <span>शाखा व्यवस्थापन</span>
                </button>
                <button onclick="switchTab('fiscal-years')" class="nav-btn w-full flex items-center text-left space-x-2.5 px-3 py-2 rounded-r text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-navy-800 transition" data-tab="fiscal-years">
                    <i data-lucide="calendar" class="w-4 h-4 flex-shrink-0"></i>
                    <span>आर्थिक वर्ष र अवधि</span>
                </button>
                <button onclick="switchTab('templates')" class="nav-btn w-full flex items-center text-left space-x-2.5 px-3 py-2 rounded-r text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-navy-800 transition" data-tab="templates">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4 flex-shrink-0"></i>
                    <span>प्रगति ढाँचा (Template Builder)</span>
                </button>
                <button onclick="switchTab('broadcast')" class="nav-btn w-full flex items-center text-left space-x-2.5 px-3 py-2 rounded-r text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-navy-800 transition" data-tab="broadcast">
                    <i data-lucide="send" class="w-4 h-4 flex-shrink-0"></i>
                    <span>सूचना तथा निर्देशन पठाउनुहोस्</span>
                </button>
                <button onclick="switchTab('users')" class="nav-btn w-full flex items-center text-left space-x-2.5 px-3 py-2 rounded-r text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-navy-800 transition" data-tab="users">
                    <i data-lucide="users" class="w-4 h-4 flex-shrink-0"></i>
                    <span>प्रयोगकर्ता व्यवस्थापन</span>
                </button>
            </div>

            <!-- Branch Nav Buttons -->
            <div id="branchNavGroup" class="space-y-0.5 hidden">
                <button onclick="switchTab('branch-dashboard')" class="nav-btn w-full flex items-center text-left space-x-2.5 px-3 py-2 rounded-r text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-navy-800 transition" data-tab="branch-dashboard">
                    <i data-lucide="layout-dashboard" class="w-4 h-4 flex-shrink-0"></i>
                    <span>शाखा ड्यासबोर्ड</span>
                </button>
                <button onclick="switchTab('progress-entry')" class="nav-btn w-full flex items-center text-left space-x-2.5 px-3 py-2 rounded-r text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-navy-800 transition" data-tab="progress-entry">
                    <i data-lucide="table" class="w-4 h-4 flex-shrink-0"></i>
                    <span>ढाँचा अनुसार प्रविष्टि</span>
                </button>
                <button onclick="switchTab('free-writing')" class="nav-btn w-full flex items-center text-left space-x-2.5 px-3 py-2 rounded-r text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-navy-800 transition" data-tab="free-writing">
                    <i data-lucide="file-pen-line" class="w-4 h-4 flex-shrink-0"></i>
                    <span>खुला प्रतिवेदन लेखन</span>
                </button>
            </div>
        </aside>

        <!-- CONTENT AREA CONTAINER -->
        <main class="flex-1 min-w-0 p-5 lg:p-6 overflow-y-auto max-w-7xl mx-auto w-full">

            <!-- VIEW 1: ADMIN DASHBOARD -->
            <section id="view-dashboard" class="tab-view space-y-5">
                <div class="border-b border-slate-300 pb-3">
                    <h2 class="text-xl font-bold text-slate-900">प्रगति व्यवस्थापन प्रणाली - मुख्य ड्यासबोर्ड</h2>
                    <p class="text-xs text-slate-600 mt-0.5">सक्रिय आर्थिक वर्ष: <strong class="text-navy-800" id="dashActiveFy">२०८३/०८४</strong> | सक्रिय प्रतिवेदन अवधि: <strong class="text-navy-800" id="dashActivePeriod">पहिलो चौमासिक</strong></p>
                </div>

                <!-- Metrics Cards Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="bg-white p-4 rounded-md border border-slate-300 flex items-center space-x-3.5 min-w-0">
                        <div class="w-11 h-11 flex-shrink-0 rounded bg-slate-100 border border-slate-200 text-navy-800 flex items-center justify-center">
                            <i data-lucide="building" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-medium text-slate-600">कुल शाखाहरू</div>
                            <div class="text-2xl font-bold text-slate-900" id="statBranches">6</div>
                        </div>
                    </div>

                    <div class="bg-white p-4 rounded-md border border-slate-300 flex items-center space-x-3.5 min-w-0">
                        <div class="w-11 h-11 flex-shrink-0 rounded bg-slate-100 border border-slate-200 text-navy-800 flex items-center justify-center">
                            <i data-lucide="users" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-medium text-slate-600">प्रयोगकर्ताहरू</div>
                            <div class="text-2xl font-bold text-slate-900" id="statUsers">7</div>
                        </div>
                    </div>

                    <div class="bg-white p-4 rounded-md border border-slate-300 flex items-center space-x-3.5 min-w-0">
                        <div class="w-11 h-11 flex-shrink-0 rounded bg-slate-100 border border-slate-200 text-navy-800 flex items-center justify-center">
                            <i data-lucide="file-text" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-medium text-slate-600">कुल प्रगति रिपोर्ट</div>
                            <div class="text-2xl font-bold text-slate-900" id="statReports">6</div>
                        </div>
                    </div>

                    <div class="bg-white p-4 rounded-md border border-slate-300 flex items-center space-x-3.5 min-w-0">
                        <div class="w-11 h-11 flex-shrink-0 rounded bg-slate-100 border border-slate-200 text-navy-800 flex items-center justify-center">
                            <i data-lucide="coins" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-medium text-slate-600">कुल खर्च रकम (रु.)</div>
                            <div class="text-xl font-bold text-slate-900 truncate" id="statExpenditure">रु. 6,545,000</div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions Bar -->
                <div class="bg-white p-5 rounded-md border border-slate-300 space-y-3">
                    <h3 class="font-bold text-base text-slate-900">द्रुत पहुँच</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                        <button type="button" onclick="switchTab('consolidated')" class="bg-slate-50 hover:bg-blue-50 border border-slate-300 p-3.5 rounded text-left space-y-1 transition">
                            <div class="flex items-center space-x-2 text-navy-800 font-semibold text-sm">
                                <i data-lucide="file-text" class="w-4 h-4 flex-shrink-0"></i>
                                <span>समग्र प्रगति प्रतिवेदन</span>
                            </div>
                            <p class="text-xs text-slate-600">शाखागत र आवधिक प्रगति फिल्टर र प्रिन्ट गर्नुहोस्</p>
                        </button>

                        <button type="button" onclick="switchTab('users')" class="bg-slate-50 hover:bg-blue-50 border border-slate-300 p-3.5 rounded text-left space-y-1 transition">
                            <div class="flex items-center space-x-2 text-navy-800 font-semibold text-sm">
                                <i data-lucide="user-plus" class="w-4 h-4 flex-shrink-0"></i>
                                <span>प्रयोगकर्ता व्यवस्थापन</span>
                            </div>
                            <p class="text-xs text-slate-600">नयाँ युजर खाता खोल्नुहोस् र शाखा तोक्नुहोस्</p>
                        </button>

                        <button type="button" onclick="switchTab('branches')" class="bg-slate-50 hover:bg-blue-50 border border-slate-300 p-3.5 rounded text-left space-y-1 transition">
                            <div class="flex items-center space-x-2 text-navy-800 font-semibold text-sm">
                                <i data-lucide="building" class="w-4 h-4 flex-shrink-0"></i>
                                <span>शाखा व्यवस्थापन</span>
                            </div>
                            <p class="text-xs text-slate-600">नयाँ शाखा थप्नुहोस् वा सम्पादन गर्नुहोस्</p>
                        </button>

                        <button type="button" onclick="switchTab('templates')" class="bg-slate-50 hover:bg-blue-50 border border-slate-300 p-3.5 rounded text-left space-y-1 transition">
                            <div class="flex items-center space-x-2 text-navy-800 font-semibold text-sm">
                                <i data-lucide="file-spreadsheet" class="w-4 h-4 flex-shrink-0"></i>
                                <span>प्रगति ढाँचा</span>
                            </div>
                            <p class="text-xs text-slate-600">इकाई र शीर्षक अनुसार ढाँचा तयार गर्नुहोस्</p>
                        </button>
                    </div>
                </div>

                <!-- Recent Submissions Table -->
                <div class="bg-white p-5 rounded-md border border-slate-300 space-y-3">
                    <div class="flex justify-between items-center">
                        <h3 class="font-bold text-base text-slate-900">हालै प्रविष्टि गरिएका प्रगति विवरणहरू</h3>
                        <button type="button" onclick="switchTab('consolidated')" class="text-navy-800 font-semibold text-xs hover:underline">सबै प्रतिवेदन हेर्नुहोस् &rarr;</button>
                    </div>
                    <div class="overflow-x-auto rounded border border-slate-300">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-300">
                                <tr>
                                    <th class="p-2.5">क्र.सं.</th>
                                    <th class="p-2.5">शाखाको नाम</th>
                                    <th class="p-2.5">आ.व. / अवधि</th>
                                    <th class="p-2.5">क्रियाकलाप</th>
                                    <th class="p-2.5">खर्च रकम (रु.)</th>
                                    <th class="p-2.5">स्थिति</th>
                                    <th class="p-2.5">कार्य</th>
                                </tr>
                            </thead>
                            <tbody id="recentSubmissionsTable">
                                <!-- Data rows injected via JS AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- VIEW 2: CONSOLIDATED VIEW & EXPORT -->
            <section id="view-consolidated" class="tab-view hidden space-y-5">
                <div class="border-b border-slate-300 pb-3 no-print">
                    <h2 class="text-xl font-bold text-slate-900">एकीकृत प्रगति विवरण फिल्टर तथा एक्सपोर्ट</h2>
                    <p class="text-xs text-slate-600 mt-0.5">सक्रिय तथा अघिल्ला अवधिको प्रगति विवरण हेर्नुहोस्, प्रिन्ट गर्नुहोस् र डाउनलोड गर्नुहोस्।</p>
                </div>

                <!-- Filter Controls -->
                <div class="bg-white p-4 rounded-md border border-slate-300 no-print flex flex-wrap items-end gap-4">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">आर्थिक वर्ष:</label>
                        <select id="filterFySelect" onchange="renderConsolidatedReport()" class="w-full border border-slate-300 rounded px-3 py-2 text-sm font-semibold text-navy-800 bg-white">
                            <!-- Populated via JS - Auto Selected Active -->
                        </select>
                    </div>

                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">प्रतिवेदन अवधि:</label>
                        <select id="filterPeriodSelect" onchange="renderConsolidatedReport()" class="w-full border border-slate-300 rounded px-3 py-2 text-sm font-semibold text-navy-800 bg-white">
                            <!-- Populated via JS - Auto Selected Active -->
                        </select>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="renderConsolidatedReport()" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm">
                            हेर्नुहोस्
                        </button>
                        <button type="button" onclick="window.print()" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                            <i data-lucide="printer" class="w-4 h-4"></i>
                            <span>Print / PDF</span>
                        </button>
                        <button type="button" onclick="exportWordDocument()" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                            <i data-lucide="file-output" class="w-4 h-4"></i>
                            <span>Word (.docx)</span>
                        </button>
                    </div>
                </div>

                <!-- Report Printable Layout Container (PRINT SCOPED DOCUMENT AREA) -->
                <div id="printableDocumentArea" class="bg-white p-8 rounded-md border border-slate-300 space-y-6">
                    <div class="text-center border-b-2 border-navy-800 pb-4 space-y-1">
                        <div class="text-red-700 font-bold text-sm">नेपाल सरकार</div>
                        <h1 class="text-2xl font-bold text-navy-800" id="repPalikaTitle">सन्दकपुर गाउँपालिका</h1>
                        <p class="text-slate-700 font-semibold text-sm">गाउँ कार्यपालिकाको कार्यालय, इलाम</p>
                        <h3 class="text-lg font-bold text-slate-900 pt-2">विषयगत शाखाहरूको एकीकृत प्रगति प्रतिवेदन</h3>
                        <p class="text-xs text-slate-600">आर्थिक वर्ष: <strong id="repFyVal">२०८३/०८४</strong> | प्रतिवेदन अवधि: <strong id="repPeriodVal">पहिलो चौमासिक</strong></p>
                    </div>

                    <div id="consolidatedReportContainer" class="space-y-6">
                        <!-- Consolidated branch tables populated via AJAX -->
                    </div>

                    <!-- Signatures Block for Printed Document -->
                    <div class="pt-12 grid grid-cols-3 gap-8 text-center text-xs font-semibold text-slate-700">
                        <div>
                            <div class="border-t border-slate-400 pt-2">तयार गर्ने (शाखा प्रमुख)</div>
                        </div>
                        <div>
                            <div class="border-t border-slate-400 pt-2">पेश गर्ने (योजना अधिकृत)</div>
                        </div>
                        <div>
                            <div class="border-t border-slate-400 pt-2">स्वीकृत गर्ने (प्रमुख प्रशासकीय अधिकृत)</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 3: BRANCH MANAGEMENT -->
            <section id="view-branches" class="tab-view hidden space-y-5">
                <div class="flex flex-wrap justify-between items-center gap-3 border-b border-slate-300 pb-3">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">शाखा व्यवस्थापन</h2>
                        <p class="text-xs text-slate-600 mt-0.5">गाउँपालिकाका विषयगत शाखाहरू थप, सम्पादन तथा व्यवस्थापन गर्नुहोस्।</p>
                    </div>
                    <button type="button" onclick="openBranchModal()" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>नयाँ शाखा थप्नुहोस्</span>
                    </button>
                </div>

                <div class="bg-white rounded-md border border-slate-300 overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-300">
                            <tr>
                                <th class="p-3">क्र.सं.</th>
                                <th class="p-3">शाखा कोड</th>
                                <th class="p-3">शाखाको नाम</th>
                                <th class="p-3">शाखा प्रमुख</th>
                                <th class="p-3">सम्पर्क</th>
                                <th class="p-3">अवस्था</th>
                                <th class="p-3">कार्य</th>
                            </tr>
                        </thead>
                        <tbody id="branchTableBody">
                            <!-- Injected via JS -->
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- VIEW 4: FISCAL YEAR & PERIOD MANAGEMENT -->
            <section id="view-fiscal-years" class="tab-view hidden space-y-5">
                <div class="border-b border-slate-300 pb-3">
                    <h2 class="text-xl font-bold text-slate-900">आर्थिक वर्ष तथा प्रतिवेदन अवधि व्यवस्थापन</h2>
                    <p class="text-xs text-slate-600 mt-0.5">आर्थिक वर्ष र प्रतिवेदन अवधि थप, सम्पादन तथा सक्रिय/निष्क्रिय नियन्त्रण गर्नुहोस्।</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <!-- Fiscal Year Panel -->
                    <div class="bg-white p-5 rounded-md border border-slate-300 space-y-4">
                        <div class="flex justify-between items-center">
                            <h3 class="font-bold text-base text-slate-900">आर्थिक वर्ष प्रबन्धन</h3>
                            <button type="button" onclick="openFyModal()" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-3 py-1.5 rounded text-xs flex items-center space-x-1">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                <span>नयाँ आ.व. थप्नुहोस्</span>
                            </button>
                        </div>

                        <div class="overflow-x-auto rounded border border-slate-300">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-300">
                                    <tr>
                                        <th class="p-2.5">क्र.सं.</th>
                                        <th class="p-2.5">आर्थिक वर्ष</th>
                                        <th class="p-2.5">अवस्था</th>
                                        <th class="p-2.5">कार्य</th>
                                    </tr>
                                </thead>
                                <tbody id="fyTableBody">
                                    <!-- Injected via JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Period Management Panel -->
                    <div class="bg-white p-5 rounded-md border border-slate-300 space-y-4">
                        <div class="flex justify-between items-center">
                            <h3 class="font-bold text-base text-slate-900">प्रतिवेदन अवधि व्यवस्थापन</h3>
                            <button type="button" onclick="openPeriodModal()" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-3 py-1.5 rounded text-xs flex items-center space-x-1">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                <span>नयाँ अवधि थप्नुहोस्</span>
                            </button>
                        </div>

                        <div class="overflow-x-auto rounded border border-slate-300">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-300">
                                    <tr>
                                        <th class="p-2.5">प्रकार</th>
                                        <th class="p-2.5">अवधिको शीर्षक</th>
                                        <th class="p-2.5">अवस्था</th>
                                        <th class="p-2.5">कार्य</th>
                                    </tr>
                                </thead>
                                <tbody id="periodTableBody">
                                    <!-- Injected via JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 5: DYNAMIC TEMPLATE BUILDER -->
            <section id="view-templates" class="tab-view hidden space-y-5">
                <div class="border-b border-slate-300 pb-3">
                    <h2 class="text-xl font-bold text-slate-900">प्रगति ढाँचा निर्माण (Template Builder)</h2>
                    <p class="text-xs text-slate-600 mt-0.5">शाखाका लागि प्रगति प्रविष्टि स्तम्भ ढाँचा सेट तथा परिमार्जन गर्नुहोस्।</p>
                </div>

                <div class="bg-white p-4 rounded-md border border-slate-300">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">शाखा चयन गर्नुहोस्:</label>
                    <select id="templateBranchSelect" onchange="loadBranchTemplate()" class="w-full md:w-96 border border-slate-300 rounded px-3 py-2 text-sm font-semibold text-navy-800 bg-white">
                        <!-- Populated via JS -->
                    </select>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div class="bg-white p-5 rounded-md border border-slate-300 space-y-3">
                        <h3 class="font-bold text-base text-slate-900">तोकिएका स्तम्भहरू (Columns)</h3>
                        <div class="overflow-x-auto rounded border border-slate-300">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-300">
                                    <tr>
                                        <th class="p-2.5">Key</th>
                                        <th class="p-2.5">Label</th>
                                        <th class="p-2.5">Type</th>
                                        <th class="p-2.5">अनिवार्य</th>
                                        <th id="templateActionHeader" class="p-2.5 hidden">कार्य</th>
                                    </tr>
                                </thead>
                                <tbody id="templateColumnsBody">
                                    <!-- Injected via JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="bg-white p-5 rounded-md border border-slate-300 space-y-4">
                        <h3 class="font-bold text-base text-slate-900">नयाँ स्तम्भ थप्नुहोस्</h3>
                        <form id="addColForm" onsubmit="handleColumnAdd(event)" class="space-y-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">स्तम्भको नाम (Label) *</label>
                                <input type="text" id="newColLabel" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="उदा: लाभान्वित जनसंख्या">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">प्रकार (Type)</label>
                                    <select id="newColType" class="w-full border border-slate-300 rounded px-3 py-2 text-sm bg-white">
                                        <option value="text">Text</option>
                                        <option value="number">Number</option>
                                        <option value="currency">Currency (Rs.)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">चौडाई (Width)</label>
                                    <input type="text" id="newColWidth" value="120px" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                                </div>
                            </div>
                            <label class="flex items-center space-x-2 text-xs font-semibold text-slate-700 cursor-pointer select-none">
                                <input type="checkbox" id="newColRequired" class="w-4 h-4 rounded border-slate-300 text-navy-800">
                                <span>अनिवार्य स्तम्भ (Required) — नभरिएसम्म शाखाले अन्तिम पेस गर्न नमिल्ने</span>
                            </label>
                            <button type="submit" class="w-full bg-navy-800 hover:bg-navy-900 text-white font-semibold py-2 rounded text-sm">स्तम्भ थप्नुहोस्</button>
                        </form>
                    </div>
                </div>
            </section>

            <!-- VIEW 6: BROADCAST ALERTS -->
            <section id="view-broadcast" class="tab-view hidden space-y-5">
                <div class="border-b border-slate-300 pb-3">
                    <h2 class="text-xl font-bold text-slate-900">सूचना तथा निर्देशन प्रसारण</h2>
                    <p class="text-xs text-slate-600 mt-0.5">विषयगत शाखाहरूलाई तोकिएको म्याद तथा प्रशासकीय निर्देशन पठाउनुहोस्।</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div class="bg-white p-5 rounded-md border border-slate-300 space-y-4">
                        <h3 class="font-bold text-base text-slate-900">नयाँ सूचना पठाउनुहोस्</h3>
                        <form onsubmit="handleSendAlert(event)" class="space-y-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">शीर्षक *</label>
                                <input type="text" id="alertTitle" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="उदा: पहिलो चौमासिक प्रतिवेदन बुझाउने म्याद सम्बन्धी">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">लक्ष्य शाखा</label>
                                    <select id="alertTargetBranch" class="w-full border border-slate-300 rounded px-3 py-2 text-sm bg-white">
                                        <option value="ALL">सबै शाखाहरू</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">प्राथमिकता</label>
                                    <select id="alertPriority" class="w-full border border-slate-300 rounded px-3 py-2 text-sm bg-white">
                                        <option value="Urgent">अत्यन्त जरुरी</option>
                                        <option value="Important">महत्वपूर्ण</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">विस्तृत सन्देश *</label>
                                <textarea id="alertMessage" rows="4" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="सबै शाखाहरूले तोकिएको मितिभित्र प्रगति विवरण पेस गर्नुहोला..."></textarea>
                            </div>
                            <button type="submit" class="w-full bg-navy-800 hover:bg-navy-900 text-white font-semibold py-2 rounded text-sm flex justify-center items-center space-x-2">
                                <i data-lucide="send" class="w-4 h-4"></i>
                                <span>सूचना प्रसारण गर्नुहोस्</span>
                            </button>
                        </form>
                    </div>

                    <div class="bg-white p-5 rounded-md border border-slate-300 space-y-3">
                        <h3 class="font-bold text-base text-slate-900">हालै जारी गरिएका सूचनाहरू</h3>
                        <div id="alertHistoryList" class="space-y-2.5 max-h-96 overflow-y-auto">
                            <!-- Injected via JS -->
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 7: USER MANAGEMENT -->
            <section id="view-users" class="tab-view hidden space-y-5">
                <div class="border-b border-slate-300 pb-3">
                    <h2 class="text-xl font-bold text-slate-900">प्रयोगकर्ता खाता व्यवस्थापन</h2>
                    <p class="text-xs text-slate-600 mt-0.5">प्रशासक र विषयगत शाखाका प्रयोगकर्ता खाताहरू नियन्त्रण गर्नुहोस्।</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <!-- Create User Form -->
                    <div class="bg-white p-5 rounded-md border border-slate-300 space-y-3.5">
                        <h3 class="font-bold text-base text-slate-900">नयाँ प्रयोगकर्ता थप्नुहोस्</h3>
                        <form onsubmit="handleCreateUser(event)" class="space-y-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">युजरनेम *</label>
                                <input type="text" id="userUsername" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="edu_user">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">पूरा नाम *</label>
                                <input type="text" id="userName" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="रामबहादुर श्रेष्ठ">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">प्रारम्भिक पासवर्ड (कम्तिमा ६ अक्षर) *</label>
                                <input type="password" id="userPassword" required minlength="6" class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="पासवर्ड तोक्नुहोस्">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">भूमिका</label>
                                <select id="userRole" class="w-full border border-slate-300 rounded px-3 py-2 text-sm bg-white">
                                    <option value="branch">शाखा प्रयोगकर्ता (Branch User)</option>
                                    <option value="admin">प्रशासक (Admin)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">सम्बन्धित शाखा</label>
                                <select id="userBranchSelect" class="w-full border border-slate-300 rounded px-3 py-2 text-sm bg-white">
                                    <!-- Populated via JS -->
                                </select>
                            </div>
                            <button type="submit" class="w-full bg-navy-800 hover:bg-navy-900 text-white font-semibold py-2 rounded text-sm">सिर्जना गर्नुहोस्</button>
                        </form>
                    </div>

                    <!-- Users Table -->
                    <div class="lg:col-span-2 bg-white p-5 rounded-md border border-slate-300 space-y-3">
                        <h3 class="font-bold text-base text-slate-900">हालका प्रयोगकर्ताहरू</h3>
                        <div class="overflow-x-auto rounded border border-slate-300">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-300">
                                    <tr>
                                        <th class="p-2.5">क्र.सं.</th>
                                        <th class="p-2.5">युजरनेम</th>
                                        <th class="p-2.5">भूमिका</th>
                                        <th class="p-2.5">सम्बन्धित शाखा</th>
                                    </tr>
                                </thead>
                                <tbody id="userTableBody">
                                    <!-- Injected via JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 8: BRANCH DASHBOARD -->
            <section id="view-branch-dashboard" class="tab-view hidden space-y-5">
                <div class="border-b border-slate-300 pb-3">
                    <h2 class="text-xl font-bold text-navy-800" id="branchDashTitle">शाखा ड्यासबोर्ड</h2>
                    <p class="text-xs text-slate-600 mt-0.5" id="branchDashSubtitle">शाखा प्रमुख विवरण</p>
                </div>

                <!-- Active Submission Window Status Card -->
                <div class="bg-white p-5 rounded-md border border-slate-300 flex flex-wrap justify-between items-center gap-4">
                    <div>
                        <div class="text-xs font-semibold text-slate-500">चालू सङ्कलन समयावधि:</div>
                        <h3 class="text-lg font-bold text-navy-800" id="branchActiveWindow">आ.व. २०८३/०८४ - पहिलो चौमासिक</h3>
                        <p class="text-xs text-red-700 font-semibold mt-0.5" id="branchActiveDeadline">अन्तिम मिति: कार्तिक ३० गते</p>
                    </div>
                    <div class="flex flex-wrap gap-2.5">
                        <button type="button" onclick="switchTab('progress-entry')" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-2">
                            <i data-lucide="table" class="w-4 h-4"></i>
                            <span>ढाँचा अनुसार प्रविष्टि</span>
                        </button>
                        <button type="button" onclick="switchTab('free-writing')" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-2">
                            <i data-lucide="file-pen-line" class="w-4 h-4"></i>
                            <span>खुला प्रतिवेदन लेखन</span>
                        </button>
                    </div>
                </div>

                <!-- Directives Notice Center -->
                <div class="bg-white p-5 rounded-md border border-slate-300 space-y-3">
                    <h3 class="font-bold text-base text-slate-900 flex items-center space-x-2">
                        <i data-lucide="bell" class="w-4 h-4 text-red-700"></i>
                        <span>गाउँपालिका प्रशासकीय निर्देशनहरू</span>
                    </h3>
                    <div id="branchNoticeFeed" class="space-y-2.5">
                        <!-- Injected via JS -->
                    </div>
                </div>

                <!-- Past Submissions History Table for Branch -->
                <div class="bg-white p-5 rounded-md border border-slate-300 space-y-3">
                    <h3 class="font-bold text-base text-slate-900">हाम्रा पुराना प्रगति विवरणहरू</h3>
                    <div class="overflow-x-auto rounded border border-slate-300">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-300">
                                <tr>
                                    <th class="p-2.5">क्र.सं.</th>
                                    <th class="p-2.5">आर्थिक वर्ष</th>
                                    <th class="p-2.5">प्रतिवेदन अवधि</th>
                                    <th class="p-2.5">प्रकार</th>
                                    <th class="p-2.5">विवरण / क्रियाकलाप</th>
                                    <th class="p-2.5">खर्च रकम (रु.)</th>
                                    <th class="p-2.5">स्थिति</th>
                                    <th class="p-2.5">पेस मिति</th>
                                    <th class="p-2.5">कार्य</th>
                                </tr>
                            </thead>
                            <tbody id="branchHistoryTableBody">
                                <!-- Injected via JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- VIEW 9: INDEPENDENT MODULE 1 — ACTIVE TEMPLATE MODE ENTRY -->
            <section id="view-progress-entry" class="tab-view hidden space-y-5">
                <div class="border-b border-slate-300 pb-3">
                    <h2 class="text-xl font-bold text-slate-900">ढाँचा अनुसार प्रविष्टि</h2>
                    <p class="text-xs text-slate-600 mt-0.5">प्रशासकले तोकेको शाखागत ढाँचामा चालू सक्रिय अवधिको प्रगति विवरण प्रविष्टि गर्नुहोस्।</p>
                </div>

                <!-- Active Period Lock Indicator Bar -->
                <div class="bg-blue-50 border border-blue-200 px-4 py-3 rounded-md flex flex-wrap justify-between items-center gap-2 text-sm text-navy-800">
                    <div>
                        चालू प्रविष्टि अवधि: <strong id="entryActivePeriodName">आ.व. २०८३/०८४ - पहिलो चौमासिक</strong>
                    </div>
                    <div class="text-xs text-slate-600">स्वतन्त्र मोड्युल: ढाँचा प्रविष्टि</div>
                </div>

                <!-- Already Submitted Lock Banner (1 Report per FY & Period) -->
                <div id="templateAlreadySubmittedBanner" class="hidden bg-emerald-50 border border-emerald-300 p-5 rounded-md space-y-3">
                    <div class="flex items-start space-x-3">
                        <i data-lucide="check-circle-2" class="w-6 h-6 text-emerald-700 flex-shrink-0 mt-0.5"></i>
                        <div class="space-y-1">
                            <h3 class="font-bold text-emerald-900 text-base">यस अवधिको प्रतिवेदन पहिले नै पेस भइसकेको छ</h3>
                            <p id="templateSubmittedInfoText" class="text-sm text-emerald-800"></p>
                            <p class="text-xs text-slate-600">एउटै आर्थिक वर्ष र प्रतिवेदन अवधिको रिपोर्ट एक पटक मात्र पेस गर्न मिल्छ। आवश्यक भएमा पेस गरिएको विवरण सम्पादन (Edit) गर्न सक्नुहुन्छ।</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2.5 pt-1">
                        <button type="button" id="btnTemplateViewSubmitted" class="bg-white hover:bg-slate-50 text-navy-800 border border-slate-300 font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                            <span>पेस गरिएको विवरण हेर्नुहोस्</span>
                        </button>
                        <button type="button" id="btnTemplateEditSubmitted" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                            <i data-lucide="pencil" class="w-4 h-4"></i>
                            <span>पेस गरिएको विवरण सम्पादन गर्नुहोस्</span>
                        </button>
                    </div>
                </div>

                <!-- Active Edit Mode Notice Banner -->
                <div id="templateEditModeBanner" class="hidden bg-amber-50 border border-amber-300 px-4 py-3 rounded-md flex flex-wrap justify-between items-center gap-3 text-sm font-semibold text-amber-900">
                    <div class="flex items-center space-x-2">
                        <i data-lucide="pencil" class="w-4 h-4 text-amber-700"></i>
                        <span>सम्पादन मोड: तपाईंले पेस गरिसक्नुभएको सक्रिय अवधिको विवरण अद्यावधिक गर्दै हुनुहुन्छ।</span>
                    </div>
                    <button type="button" onclick="cancelEditSubmittedReport()" class="bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 px-3 py-1 rounded text-xs font-semibold">
                        सम्पादन रद्द गर्नुहोस्
                    </button>
                </div>

                <!-- Dynamic Template Mode Entry Form Table -->
                <div id="entryContainerTemplate" class="bg-white p-5 rounded-md border border-slate-300 space-y-4">
                    <div class="flex flex-wrap justify-between items-center gap-2">
                        <div>
                            <h3 class="font-bold text-base text-slate-900" id="entryFormBranchTitle">शाखा प्रगति प्रविष्टि फारम</h3>
                            <p class="text-xs text-slate-600"><span class="text-red-600 font-bold">*</span> चिन्ह भएका अनिवार्य स्तम्भहरू सबै भरिएपछि मात्र अन्तिम पेस गर्न मिल्नेछ।</p>
                        </div>
                        <div class="font-bold text-emerald-700 text-base">
                            कुल खर्च रकम: <span id="entryTotalExpenditure">रु. ०</span>
                        </div>
                    </div>

                    <!-- Inline Required Fields Validation Error Box -->
                    <div id="entryValidationAlert" class="hidden bg-red-50 border border-red-300 text-red-800 px-4 py-2.5 rounded text-xs font-semibold">
                        <div id="entryValidationMsg"></div>
                    </div>

                    <div class="overflow-x-auto rounded border border-slate-300">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead id="entryTableHeader" class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-300">
                                <!-- Injected dynamically based on branch active JSON template -->
                            </thead>
                            <tbody id="entryTableRows">
                                <!-- Interactive input rows injected via JS -->
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap justify-between items-center gap-3 pt-2">
                        <button type="button" onclick="addEntryRow()" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold px-3.5 py-2 rounded flex items-center space-x-1.5 text-sm">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>थप १ हरफ</span>
                        </button>

                        <div id="templateNormalActions" class="flex space-x-2.5">
                            <button type="button" onclick="saveProgressSubmission('Draft', 'template')" class="bg-slate-600 hover:bg-slate-700 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                <span>मस्यौदा साच्नुहोस्</span>
                            </button>
                            <button type="button" onclick="saveProgressSubmission('Submitted', 'template')" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                                <i data-lucide="send" class="w-4 h-4"></i>
                                <span>अन्तिम पेस गर्नुहोस्</span>
                            </button>
                        </div>

                        <div id="templateEditActions" class="hidden flex space-x-2.5">
                            <button type="button" onclick="cancelEditSubmittedReport()" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold px-4 py-2 rounded text-sm">
                                रद्द गर्नुहोस्
                            </button>
                            <button type="button" onclick="saveProgressSubmission('Submitted', 'template')" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                <span>विवरण अद्यावधिक गर्नुहोस्</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 10: INDEPENDENT MODULE 2 — FREE-WRITING MODE -->
            <section id="view-free-writing" class="tab-view hidden space-y-5">
                <div class="border-b border-slate-300 pb-3">
                    <h2 class="text-xl font-bold text-slate-900">खुला प्रतिवेदन लेखन</h2>
                    <p class="text-xs text-slate-600 mt-0.5">यहाँ खुला लेखन बक्स प्रयोग गर्नुहोस् वा आफ्नै आवश्यकताअनुसार तालिका सिर्जना गरी प्रगति पेस गर्नुहोस्।</p>
                </div>

                <!-- Active Period Lock Indicator Bar -->
                <div class="bg-blue-50 border border-blue-200 px-4 py-3 rounded-md flex flex-wrap justify-between items-center gap-2 text-sm text-navy-800">
                    <div>
                        चालू प्रविष्टि अवधि: <strong id="freeActivePeriodName">आ.व. २०८३/०८४ - पहिलो चौमासिक</strong>
                    </div>
                    <div class="text-xs text-slate-600">स्वतन्त्र मोड्युल: खुला लेखन / आफ्नै तालिका</div>
                </div>

                <!-- Already Submitted Lock Banner (1 Report per FY & Period) -->
                <div id="freeAlreadySubmittedBanner" class="hidden bg-emerald-50 border border-emerald-300 p-5 rounded-md space-y-3">
                    <div class="flex items-start space-x-3">
                        <i data-lucide="check-circle-2" class="w-6 h-6 text-emerald-700 flex-shrink-0 mt-0.5"></i>
                        <div class="space-y-1">
                            <h3 class="font-bold text-emerald-900 text-base">यस अवधिको प्रतिवेदन पहिले नै पेस भइसकेको छ</h3>
                            <p id="freeSubmittedInfoText" class="text-sm text-emerald-800"></p>
                            <p class="text-xs text-slate-600">एउटै आर्थिक वर्ष र प्रतिवेदन अवधिको रिपोर्ट एक पटक मात्र पेस गर्न मिल्छ। आवश्यक भएमा पेस गरिएको विवरण सम्पादन (Edit) गर्न सक्नुहुन्छ।</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2.5 pt-1">
                        <button type="button" id="btnFreeViewSubmitted" class="bg-white hover:bg-slate-50 text-navy-800 border border-slate-300 font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                            <span>पेस गरिएको विवरण हेर्नुहोस्</span>
                        </button>
                        <button type="button" id="btnFreeEditSubmitted" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                            <i data-lucide="pencil" class="w-4 h-4"></i>
                            <span>पेस गरिएको विवरण सम्पादन गर्नुहोस्</span>
                        </button>
                    </div>
                </div>

                <!-- Active Edit Mode Notice Banner -->
                <div id="freeEditModeBanner" class="hidden bg-amber-50 border border-amber-300 px-4 py-3 rounded-md flex flex-wrap justify-between items-center gap-3 text-sm font-semibold text-amber-900">
                    <div class="flex items-center space-x-2">
                        <i data-lucide="pencil" class="w-4 h-4 text-amber-700"></i>
                        <span>सम्पादन मोड: तपाईंले पेस गरिसक्नुभएको सक्रिय अवधिको खुला प्रतिवेदन अद्यावधिक गर्दै हुनुहुन्छ।</span>
                    </div>
                    <button type="button" onclick="cancelEditSubmittedReport()" class="bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 px-3 py-1 rounded text-xs font-semibold">
                        सम्पादन रद्द गर्नुहोस्
                    </button>
                </div>

                <!-- Free-Writing Workspace Wrapper -->
                <div id="freeWritingWorkspace" class="space-y-5">
                    <!-- Sub-Mode Selector: Free Text Box vs Custom Table vs Both -->
                    <div class="bg-white p-4 rounded-md border border-slate-300 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs font-semibold text-slate-700">लेखन ढाँचा चयन गर्नुहोस्:</div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="btnFreeSubText" onclick="setFreeSubMode('text')" class="px-3.5 py-1.5 rounded font-semibold text-xs text-white bg-navy-800 flex items-center space-x-1.5 transition">
                                <i data-lucide="file-text" class="w-4 h-4"></i>
                                <span>खुला लेखन बक्स</span>
                            </button>
                            <button type="button" id="btnFreeSubTable" onclick="setFreeSubMode('table')" class="px-3.5 py-1.5 rounded font-semibold text-xs text-slate-700 bg-slate-200 hover:bg-slate-300 flex items-center space-x-1.5 transition">
                                <i data-lucide="grid-3x3" class="w-4 h-4"></i>
                                <span>आफ्नै तालिका बनाउनुहोस्</span>
                            </button>
                            <button type="button" id="btnFreeSubBoth" onclick="setFreeSubMode('both')" class="px-3.5 py-1.5 rounded font-semibold text-xs text-slate-700 bg-slate-200 hover:bg-slate-300 flex items-center space-x-1.5 transition">
                                <i data-lucide="layout-list" class="w-4 h-4"></i>
                                <span>दुवै (पाठ र तालिका)</span>
                            </button>
                        </div>
                    </div>

                    <!-- Validation Error Box for Free-Writing Mode -->
                    <div id="freeValidationAlert" class="hidden bg-red-50 border border-red-300 text-red-800 px-4 py-2.5 rounded text-xs font-semibold">
                        <div id="freeValidationMsg"></div>
                    </div>

                    <!-- Option 1: Free Text Box -->
                    <div id="freeTextEditorCard" class="bg-white p-5 rounded-md border border-slate-300 space-y-3">
                        <h3 class="font-bold text-base text-slate-900">खुला प्रतिवेदन तथा गुणात्मक विवरण</h3>
                        <p class="text-xs text-slate-600">शाखाका मुख्य उपलब्धि, गतिविधि, चुनौती तथा भावी कार्ययोजना यहाँ विस्तृत विवरणका रूपमा लेख्नुहोस्।</p>
                        <textarea id="freeWritingTextArea" rows="9" oninput="hideFreeValidationAlert()" class="w-full border border-slate-300 rounded p-3 text-sm" placeholder="यस अवधिमा शाखाबाट सम्पादन गरिएका कार्यहरूको विवरण यहाँ लेख्नुहोस्..."></textarea>
                    </div>

                    <!-- Option 2: User-Created Custom Table Builder -->
                    <div id="freeCustomTableCard" class="bg-white p-5 rounded-md border border-slate-300 space-y-4 hidden">
                        <div class="border-b border-slate-200 pb-3">
                            <h3 class="font-bold text-base text-slate-900">आफ्नै तालिका निर्माण</h3>
                            <p class="text-xs text-slate-600">आवश्यकताअनुसार स्तम्भ (Columns) र हरफ (Rows) राखेर आफ्नै तालिका सिर्जना तथा सम्पादन गर्नुहोस्।</p>
                        </div>

                        <!-- Quick Table Generator Bar -->
                        <div class="bg-slate-50 border border-slate-200 p-3.5 rounded grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <div class="md:col-span-5">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">तालिकाको शीर्षक</label>
                                <input type="text" id="newCustomTableTitle" class="w-full border border-slate-300 rounded px-3 py-1.5 text-sm bg-white" placeholder="उदा: विद्यालय अनुगमन तथा निरीक्षण विवरण">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">स्तम्भ (Cols)</label>
                                <input type="number" id="newCustomTableCols" value="4" min="1" max="15" class="w-full border border-slate-300 rounded px-3 py-1.5 text-sm bg-white">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">हरफ (Rows)</label>
                                <input type="number" id="newCustomTableRows" value="3" min="1" max="50" class="w-full border border-slate-300 rounded px-3 py-1.5 text-sm bg-white">
                            </div>
                            <div class="md:col-span-3">
                                <button type="button" onclick="createCustomFreeTable()" class="w-full bg-navy-800 hover:bg-navy-900 text-white font-semibold px-3 py-1.5 rounded text-sm flex items-center justify-center space-x-1.5">
                                    <i data-lucide="plus" class="w-4 h-4"></i>
                                    <span>नयाँ तालिका बनाउनुहोस्</span>
                                </button>
                            </div>
                        </div>

                        <!-- Rendered Custom Tables List -->
                        <div id="customTablesList" class="space-y-5">
                            <!-- User-created editable tables injected via JS -->
                        </div>
                    </div>

                    <!-- Independent Save / Final Submit Controls -->
                    <div class="bg-white p-4 rounded-md border border-slate-300 flex flex-wrap justify-between items-center gap-3">
                        <div class="text-xs text-slate-600">
                            <strong>नोट:</strong> एउटै आर्थिक वर्ष र प्रतिवेदन अवधिमा ढाँचा वा खुला प्रतिवेदन मध्ये कुनै एक मात्र एक पटक पेस गर्न मिल्छ।
                        </div>
                        <div id="freeNormalActions" class="flex space-x-2.5">
                            <button type="button" onclick="saveProgressSubmission('Draft', 'freewriting')" class="bg-slate-600 hover:bg-slate-700 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                <span>मस्यौदा साच्नुहोस्</span>
                            </button>
                            <button type="button" onclick="saveProgressSubmission('Submitted', 'freewriting')" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                                <i data-lucide="send" class="w-4 h-4"></i>
                                <span>अन्तिम पेस गर्नुहोस्</span>
                            </button>
                        </div>
                        <div id="freeEditActions" class="hidden flex space-x-2.5">
                            <button type="button" onclick="cancelEditSubmittedReport()" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold px-4 py-2 rounded text-sm">
                                रद्द गर्नुहोस्
                            </button>
                            <button type="button" onclick="saveProgressSubmission('Submitted', 'freewriting')" class="bg-navy-800 hover:bg-navy-900 text-white font-semibold px-4 py-2 rounded text-sm flex items-center space-x-1.5">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                <span>विवरण अद्यावधिक गर्नुहोस्</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </div>

    <!-- TOAST NOTIFICATION CONTAINER -->
    <div id="toastContainer" class="fixed bottom-5 right-5 z-[9999] space-y-2 no-print pointer-events-none"></div>

    <!-- MAIN APP JAVASCRIPT (ES6 AJAX Controller) -->
    <script src="assets/js/app.js"></script>
</body>
</html>
