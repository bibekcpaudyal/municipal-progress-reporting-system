// Municipal Progress Reporting System - ES6 Vanilla JS AJAX Application Controller

let appState = {
    branches: [],
    users: [],
    fiscalYears: [],
    periods: [],
    templates: {},
    alerts: [],
    submissions: [],
    currentUser: null,
    activeTab: 'dashboard',
    entryRows: [],
    freeSubMode: 'text',
    customTables: [],
    editingSubmissionId: null
};

// Initialize Application on Page Load
document.addEventListener('DOMContentLoaded', () => {
    checkAuthSession();
});

// Non-blocking Same-Page Toast Notification
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const colors = type === 'error'
        ? 'bg-red-600 text-white border-red-700'
        : 'bg-emerald-600 text-white border-emerald-700';

    const toast = document.createElement('div');
    toast.className = `${colors} px-4 py-2.5 rounded shadow-md border text-sm font-semibold flex items-center space-x-2 pointer-events-auto transition-all duration-300`;
    toast.innerText = message;

    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(8px)';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Check Session Authentication via AJAX
async function checkAuthSession() {
    try {
        const response = await fetch('api/auth.php?action=check', { cache: 'no-store' });
        const res = await response.json();

        if (res.logged_in) {
            appState.currentUser = res.user;
            document.getElementById('loginScreen').classList.add('hidden');
            await loadAppData(false);
        } else {
            appState.currentUser = null;
            document.getElementById('loginScreen').classList.remove('hidden');
        }
        lucide.createIcons();
    } catch (e) {
        console.error('Session check failed:', e);
        document.getElementById('loginScreen').classList.remove('hidden');
    }
}

// Handle Login Form Submission via AJAX
async function handleLoginSubmit(event) {
    event.preventDefault();
    const errorBox = document.getElementById('loginErrorMsg');
    errorBox.classList.add('hidden');

    const username = document.getElementById('loginUsername').value;
    const password = document.getElementById('loginPassword').value;

    try {
        const response = await fetch('api/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, password })
        });
        const res = await response.json();

        if (res.success) {
            appState.currentUser = res.user;
            appState.entryRows = [];
            appState.freeSubMode = 'text';
            appState.editingSubmissionId = null;
            document.getElementById('loginPassword').value = '';
            resetFreeWritingForm();
            document.getElementById('loginScreen').classList.add('hidden');
            await loadAppData(false);
        } else {
            errorBox.innerText = res.message || 'लगइन असफल भयो!';
            errorBox.classList.remove('hidden');
        }
    } catch (e) {
        console.error('Login request error:', e);
        errorBox.innerText = 'सर्भरसँग सम्पर्क हुन सकेन!';
        errorBox.classList.remove('hidden');
    }
}

// Change Password Modal Handlers
function openPasswordModal() {
    document.getElementById('currentPasswordInput').value = '';
    document.getElementById('newPasswordInput').value = '';
    document.getElementById('confirmPasswordInput').value = '';
    document.getElementById('passwordModal').classList.remove('hidden');
}

function closePasswordModal() {
    document.getElementById('passwordModal').classList.add('hidden');
}

async function handleChangePassword(event) {
    event.preventDefault();
    const current_password = document.getElementById('currentPasswordInput').value;
    const new_password = document.getElementById('newPasswordInput').value;
    const confirm_password = document.getElementById('confirmPasswordInput').value;

    if (new_password !== confirm_password) {
        showToast('नयाँ पासवर्ड र पुनः लेखिएको पासवर्ड मिलेन!', 'error');
        return;
    }

    try {
        const response = await fetch('api/auth.php?action=change_password', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ current_password, new_password })
        });
        const res = await response.json();
        if (res.success) {
            closePasswordModal();
            showToast(res.message || 'पासवर्ड सफलतापूर्वक परिवर्तन गरियो।');
        } else {
            showToast(res.message || 'पासवर्ड परिवर्तन गर्न असफल भयो!', 'error');
        }
    } catch (e) {
        console.error('Password change error:', e);
        showToast('सर्भरसँग सम्पर्क हुन सकेन!', 'error');
    }
}

// Logout Handler via AJAX
async function handleLogout() {
    if (!confirm('के तपाईं लगआउट गर्न चाहनुहुन्छ?')) return;
    try {
        await fetch('api/auth.php?action=logout', { method: 'POST' });
        appState.currentUser = null;
        appState.activeTab = null;
        appState.entryRows = [];
        appState.freeSubMode = 'text';
        appState.editingSubmissionId = null;
        resetFreeWritingForm();
        document.getElementById('loginScreen').classList.remove('hidden');
    } catch (e) {
        console.error('Logout error:', e);
    }
}

// Fetch Master Application Data via AJAX (preserves active tab by default on updates)
async function loadAppData(preserveTab = true) {
    try {
        const response = await fetch('api/data.php?action=init', { cache: 'no-store' });
        if (response.status === 401) {
            appState.currentUser = null;
            document.getElementById('loginScreen').classList.remove('hidden');
            return;
        }
        const data = await response.json();
        
        if (data.success) {
            appState.branches = data.branches;
            appState.users = data.users;
            appState.fiscalYears = data.fiscalYears;
            appState.periods = data.periods;
            appState.templates = data.templates;
            appState.alerts = data.alerts;
            appState.submissions = data.submissions;

            if (data.currentUser) {
                appState.currentUser = data.currentUser;
            }

            renderDashboardData();
            renderConsolidatedFilters();
            renderBranchList();
            renderFiscalYearList();
            renderTemplateBuilder();
            renderAlertsList();
            renderUserList();
            renderUserRoleUI(preserveTab);

            lucide.createIcons();
        }
    } catch (e) {
        console.error('Error loading initial app data:', e);
    }
}

// Render UI Elements based on Logged In Role (stays on current tab when preserveTab is true)
function renderUserRoleUI(preserveTab = false) {
    if (!appState.currentUser) return;
    const isBranch = appState.currentUser.role === 'branch';
    
    document.getElementById('currentUserLabel').innerText = appState.currentUser.name;
    document.getElementById('currentUserSub').innerText = isBranch ? 'विषयगत शाखा युजर' : 'मुख्य प्रशासक (Admin)';
    document.getElementById('sidebarRoleLabel').innerText = isBranch ? 'विषयगत शाखा' : 'प्रशासकीय नियन्त्रण';

    const allowedTabs = isBranch
        ? ['branch-dashboard', 'progress-entry', 'free-writing']
        : ['dashboard', 'consolidated', 'branches', 'fiscal-years', 'templates', 'broadcast', 'users'];

    if (isBranch) {
        document.getElementById('adminNavGroup').classList.add('hidden');
        document.getElementById('branchNavGroup').classList.remove('hidden');
    } else {
        document.getElementById('adminNavGroup').classList.remove('hidden');
        document.getElementById('branchNavGroup').classList.add('hidden');
    }

    const defaultTab = isBranch ? 'branch-dashboard' : 'dashboard';
    const targetTab = (preserveTab && allowedTabs.includes(appState.activeTab))
        ? appState.activeTab
        : defaultTab;

    switchTab(targetTab);
}

// Tab Switcher Controller
function switchTab(tabName) {
    appState.activeTab = tabName;

    // Clear edit mode when navigating back to dashboard
    if (tabName === 'branch-dashboard') {
        appState.editingSubmissionId = null;
    }

    document.querySelectorAll('.tab-view').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active', 'bg-blue-50', 'text-navy-800'));

    const targetView = document.getElementById(`view-${tabName}`);
    if (targetView) targetView.classList.remove('hidden');

    const activeBtn = document.querySelector(`[data-tab="${tabName}"]`);
    if (activeBtn) activeBtn.classList.add('active', 'bg-blue-50', 'text-navy-800');

    if (tabName === 'consolidated') renderConsolidatedReport();
    if (tabName === 'branch-dashboard') renderBranchDashboard();
    if (tabName === 'progress-entry') initProgressEntryForm();
    if (tabName === 'free-writing') initFreeWritingForm();

    lucide.createIcons();
}

// Render Admin Dashboard Data (Full Municipal Metrics)
function renderDashboardData() {
    const activeFy = appState.fiscalYears.find(f => f.is_current == 1) || appState.fiscalYears[0];
    const activeP = appState.periods.find(p => p.is_current == 1) || appState.periods[0];

    document.getElementById('dashActiveFy').innerText = activeFy ? activeFy.title : '२०८१/०८२';
    document.getElementById('dashActivePeriod').innerText = activeP ? activeP.title : 'प्रथम त्रैमासिक';
    document.getElementById('headerActiveFy').innerText = `आ.व.: ${activeFy ? activeFy.title : '२०८१/०८२'}`;

    document.getElementById('statBranches').innerText = appState.branches.filter(b => b.status === 'Active').length;
    document.getElementById('statUsers').innerText = appState.users.length;
    
    const submittedList = appState.submissions.filter(s => s.status === 'Submitted');
    document.getElementById('statReports').innerText = submittedList.length;

    let totalSpent = 0;
    submittedList.forEach(s => {
        (s.template_data || []).forEach(r => {
            totalSpent += Number(r.expenditureRs) || 0;
        });
    });
    document.getElementById('statExpenditure').innerText = `रु. ${totalSpent.toLocaleString('ne-NP')}`;

    // Table rows for recent submissions
    const tableBody = document.getElementById('recentSubmissionsTable');
    tableBody.innerHTML = '';

    if (appState.submissions.length === 0) {
        tableBody.innerHTML = `<tr><td colspan="7" class="p-6 text-center text-slate-400">कुनै पनि प्रगति विवरण प्राप्त भएको छैन।</td></tr>`;
        return;
    }

    appState.submissions.forEach((sub, idx) => {
        const isFree = sub.entry_mode === 'freewriting';
        const subSpent = (sub.template_data || []).reduce((sum, item) => sum + (Number(item.expenditureRs) || 0), 0);
        let summaryText = 'विस्तृत विवरण';
        if (isFree) {
            const tblCount = (sub.custom_tables || []).length;
            const hasTxt = !!(sub.free_writing_text && sub.free_writing_text.trim());
            if (tblCount > 0 && hasTxt) summaryText = `खुला लेखन + ${tblCount} आफ्नै तालिका`;
            else if (tblCount > 0) summaryText = sub.custom_tables[0]?.title || `${tblCount} आफ्नै तालिका`;
            else if (hasTxt) summaryText = sub.free_writing_text.trim().slice(0, 45) + (sub.free_writing_text.trim().length > 45 ? '...' : '');
            else summaryText = 'खुला प्रतिवेदन';
        } else if (sub.template_data && sub.template_data[0] && sub.template_data[0].activity) {
            summaryText = sub.template_data[0].activity;
        }

        const modePill = isFree
            ? '<span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800">खुला प्रतिवेदन</span>'
            : '<span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-navy-800">ढाँचा</span>';

        const tr = document.createElement('tr');
        tr.className = 'border-b border-slate-100 hover:bg-slate-50';
        tr.innerHTML = `
            <td class="p-3">${idx + 1}</td>
            <td class="p-3 font-bold text-navy-800">${sub.branch_name}${modePill}</td>
            <td class="p-3">${sub.fiscal_year_title} (${sub.period_title})</td>
            <td class="p-3 font-semibold">${escapeHtmlAttr(summaryText)}</td>
            <td class="p-3 font-bold text-emerald-600">${isFree ? '-' : `रु. ${subSpent.toLocaleString('ne-NP')}`}</td>
            <td class="p-3">
                <span class="px-2.5 py-1 rounded-full text-xs font-bold ${sub.status === 'Submitted' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">
                    ${sub.status === 'Submitted' ? 'अन्तिम पेश भएको' : 'मस्यौदा (Draft)'}
                </span>
            </td>
            <td class="p-3">
                <button type="button" onclick="openSubmissionViewModal(${sub.id})" class="bg-blue-50 hover:bg-blue-100 text-navy-800 border border-blue-200 px-2.5 py-1 rounded text-xs font-bold">हेर्नुहोस्</button>
            </td>
        `;
        tableBody.appendChild(tr);
    });
}

// Consolidated Filters & Report Renderer (Auto Selected Active)
function renderConsolidatedFilters() {
    const fySelect = document.getElementById('filterFySelect');
    const pSelect = document.getElementById('filterPeriodSelect');

    fySelect.innerHTML = appState.fiscalYears.map(f => `
        <option value="${f.id}" ${f.is_current == 1 ? 'selected' : ''}>${f.title} ${f.is_current == 1 ? '(सक्रिय चालू)' : ''}</option>
    `).join('');

    pSelect.innerHTML = appState.periods.map(p => `
        <option value="${p.id}" ${p.is_current == 1 ? 'selected' : ''}>${p.title} ${p.is_current == 1 ? '(सक्रिय चालू)' : ''}</option>
    `).join('');
}

function renderConsolidatedReport() {
    const fyId = document.getElementById('filterFySelect').value;
    const periodId = document.getElementById('filterPeriodSelect').value;

    const fyObj = appState.fiscalYears.find(f => f.id == fyId) || appState.fiscalYears[0];
    const pObj = appState.periods.find(p => p.id == periodId) || appState.periods[0];

    document.getElementById('repFyVal').innerText = fyObj ? fyObj.title : '';
    document.getElementById('repPeriodVal').innerText = pObj ? pObj.title : '';

    const matchingSubmissions = appState.submissions.filter(s => s.fiscal_year_id == fyId && s.period_id == periodId && s.status === 'Submitted');
    const container = document.getElementById('consolidatedReportContainer');
    container.innerHTML = '';

    if (matchingSubmissions.length === 0) {
        container.innerHTML = `
            <div class="text-center py-10 text-slate-400">
                छानिएको अवधि (${fyObj?.title} - ${pObj?.title}) का लागि कुनै स्वीकृत प्रगति प्रतिवेदन प्राप्त भएको छैन।
            </div>
        `;
        return;
    }

    matchingSubmissions.forEach((sub, sIdx) => {
        const isFree = sub.entry_mode === 'freewriting';
        const schema = appState.templates[sub.branch_id] || appState.templates['default'] || [];

        let templateTableHtml = '';
        if (!isFree && sub.template_data && sub.template_data.length > 0) {
            const tableHeaderCols = schema.map(c => `<th class="p-2 border border-slate-300 bg-slate-100 text-xs">${c.label}</th>`).join('');
            const tableDataRows = sub.template_data.map((row, rIdx) => {
                const cells = schema.map(c => {
                    let val = row[c.key];
                    if (c.key === 'sn') val = rIdx + 1;
                    if (c.key === 'expenditureRs' && val !== '' && val !== undefined && !isNaN(Number(val))) {
                        val = `रु. ${Number(val).toLocaleString('ne-NP')}`;
                    }
                    return `<td class="p-2 border border-slate-300 text-xs">${val !== undefined && val !== '' ? escapeHtmlAttr(val) : '-'}</td>`;
                }).join('');
                return `<tr>${cells}</tr>`;
            }).join('');

            templateTableHtml = `
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse border border-slate-300">
                        <thead><tr>${tableHeaderCols}</tr></thead>
                        <tbody>${tableDataRows}</tbody>
                    </table>
                </div>
            `;
        }

        let customTablesHtml = '';
        if (sub.custom_tables && sub.custom_tables.length > 0) {
            customTablesHtml = sub.custom_tables.map((tbl, tIdx) => {
                const headers = (tbl.headers || []).map(h => `<th class="p-2 border border-slate-300 bg-slate-100 text-xs">${escapeHtmlAttr(h || '-')}</th>`).join('');
                const rows = (tbl.rows || []).map(r => {
                    const cells = (tbl.headers || []).map((_, cIdx) => {
                        const val = r[cIdx];
                        return `<td class="p-2 border border-slate-300 text-xs">${val !== undefined && String(val).trim() !== '' ? escapeHtmlAttr(val) : '-'}</td>`;
                    }).join('');
                    return `<tr>${cells}</tr>`;
                }).join('');

                return `
                    <div class="space-y-1.5">
                        ${tbl.title ? `<div class="font-bold text-slate-800 text-xs">${escapeHtmlAttr(tbl.title)}</div>` : `<div class="font-bold text-slate-800 text-xs">तालिका ${tIdx + 1}</div>`}
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse border border-slate-300">
                                <thead><tr>${headers}</tr></thead>
                                <tbody>${rows}</tbody>
                            </table>
                        </div>
                    </div>
                `;
            }).join('');
        }

        const freeTextHtml = sub.free_writing_text && sub.free_writing_text.trim() ? `
            <div class="bg-slate-50 p-3 rounded border border-slate-300 text-xs space-y-1">
                <div class="font-bold text-slate-700">खुला / गुणात्मक प्रतिवेदन विवरण:</div>
                <p class="text-slate-700 whitespace-pre-line">${escapeHtmlAttr(sub.free_writing_text)}</p>
            </div>
        ` : '';

        const modeLabel = isFree ? ' (खुला प्रतिवेदन)' : ' (ढाँचा अनुसार)';

        const card = document.createElement('div');
        card.className = 'space-y-3 page-break';
        card.innerHTML = `
            <div class="bg-slate-100 p-3 rounded-lg font-bold text-navy-800 text-base border-l-4 border-l-navy-800 flex justify-between">
                <span>${sIdx + 1}. ${sub.branch_name}<span class="text-xs font-semibold text-slate-500">${modeLabel}</span></span>
                <span class="text-xs text-emerald-600 font-bold">पेस मिति: ${sub.submitted_at || ''}</span>
            </div>
            ${templateTableHtml}
            ${freeTextHtml}
            ${customTablesHtml}
        `;
        container.appendChild(card);
    });
}

// Branch Profile Dashboard & Isolated History Renderer
function renderBranchDashboard() {
    if (!appState.currentUser || !appState.currentUser.branch_id) return;
    const branch = appState.branches.find(b => b.id == appState.currentUser.branch_id) || appState.branches[0];

    const activeFy = appState.fiscalYears.find(f => f.is_current == 1) || appState.fiscalYears[0];
    const activeP = appState.periods.find(p => p.is_current == 1) || appState.periods[0];

    document.getElementById('branchDashTitle').innerText = `${branch.name} - शाखा प्रोफाइल`;
    document.getElementById('branchDashSubtitle').innerText = `शाखा प्रमुख: ${branch.head} | सम्पर्क: ${branch.phone} (${branch.email})`;
    document.getElementById('branchActiveWindow').innerText = `आ.व. ${activeFy?.title} - ${activeP?.title}`;
    document.getElementById('branchActiveDeadline').innerText = `अन्तिम मिति: ${activeP?.deadline || 'तोकिएको समय'}`;

    // Directives Feed
    const feed = document.getElementById('branchNoticeFeed');
    const myAlerts = appState.alerts.filter(a => a.target_branch_id === 'ALL' || a.target_branch_id == branch.id);
    
    feed.innerHTML = myAlerts.length === 0 ? '<p class="text-slate-400 text-xs">कुनै नयाँ निर्देशन सूचना छैन।</p>' : 
        myAlerts.map(a => `
            <div class="p-3 bg-amber-50 border-l-4 border-l-amber-500 rounded-lg text-xs space-y-1">
                <div class="font-bold text-amber-900">${a.title}</div>
                <p class="text-slate-700">${a.message}</p>
                <div class="text-[10px] text-slate-400">जारी मिति: ${a.date} | प्रेषक: ${a.sender}</div>
            </div>
        `).join('');

    // Isolated Submission History Table for THIS branch only
    const tbody = document.getElementById('branchHistoryTableBody');
    tbody.innerHTML = '';

    const mySubmissions = appState.submissions.filter(s => s.branch_id == branch.id);
    if (mySubmissions.length === 0) {
        tbody.innerHTML = `<tr><td colspan="9" class="p-4 text-center text-slate-400">यस शाखाबाट कुनै पनि विगतको प्रगति विवरण प्राप्त भएको छैन।</td></tr>`;
        return;
    }

    mySubmissions.forEach((sub, idx) => {
        const isFree = sub.entry_mode === 'freewriting';
        const totalSpent = (sub.template_data || []).reduce((sum, item) => sum + (Number(item.expenditureRs) || 0), 0);
        let detailLabel = `${(sub.template_data || []).length} वटा क्रियाकलाप`;
        if (isFree) {
            const tCnt = (sub.custom_tables || []).length;
            const hasTxt = !!(sub.free_writing_text && sub.free_writing_text.trim());
            if (hasTxt && tCnt > 0) detailLabel = `खुला पाठ + ${tCnt} तालिका`;
            else if (tCnt > 0) detailLabel = `${tCnt} आफ्नै तालिका`;
            else detailLabel = 'खुला लेखन विवरण';
        }

        const isActivePeriod = activeFy && activeP && sub.fiscal_year_id == activeFy.id && sub.period_id == activeP.id;
        const canEditSubmitted = sub.status === 'Submitted' && isActivePeriod;
        const canResumeDraft = sub.status === 'Draft' && isActivePeriod;

        const tr = document.createElement('tr');
        tr.className = 'border-b border-slate-100 hover:bg-slate-50';
        tr.innerHTML = `
            <td class="p-3">${idx + 1}</td>
            <td class="p-3 font-bold text-navy-800">${sub.fiscal_year_title}</td>
            <td class="p-3">${sub.period_title}</td>
            <td class="p-3">
                <span class="px-2 py-0.5 rounded-full text-xs font-bold ${isFree ? 'bg-indigo-100 text-indigo-800' : 'bg-blue-100 text-navy-800'}">
                    ${isFree ? 'खुला प्रतिवेदन' : 'ढाँचा (Template)'}
                </span>
            </td>
            <td class="p-3">${detailLabel}</td>
            <td class="p-3 font-bold text-emerald-600">${isFree ? '-' : `रु. ${totalSpent.toLocaleString('ne-NP')}`}</td>
            <td class="p-3">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold ${sub.status === 'Submitted' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">
                    ${sub.status === 'Submitted' ? 'अन्तिम पेस भएको' : 'मस्यौदा (Draft)'}
                </span>
            </td>
            <td class="p-3 text-xs">${sub.submitted_at || '-'}</td>
            <td class="p-3">
                <div class="flex items-center space-x-1.5">
                    <button type="button" onclick="openSubmissionViewModal(${sub.id})" class="bg-blue-50 hover:bg-blue-100 text-navy-800 border border-blue-200 px-2.5 py-1 rounded text-xs font-bold flex items-center space-x-1">
                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                        <span>हेर्नुहोस्</span>
                    </button>
                    ${canEditSubmitted ? `
                        <button type="button" onclick="startEditSubmittedReport(${sub.id})" class="bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 px-2.5 py-1 rounded text-xs font-bold flex items-center space-x-1">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            <span>सम्पादन</span>
                        </button>
                    ` : ''}
                    ${canResumeDraft ? `
                        <button type="button" onclick="switchTab('${isFree ? 'free-writing' : 'progress-entry'}')" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 px-2.5 py-1 rounded text-xs font-bold">
                            खोल्नुहोस्
                        </button>
                    ` : ''}
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    });
    lucide.createIcons();
}

// Helper: Find any already-Submitted report for this branch in the currently active FY & Period (either mode)
function getActiveSubmittedForBranch(branchId) {
    const activeFy = appState.fiscalYears.find(f => f.is_current == 1) || appState.fiscalYears[0];
    const activeP = appState.periods.find(p => p.is_current == 1) || appState.periods[0];
    if (!activeFy || !activeP) return null;

    return appState.submissions.find(
        s => s.branch_id == branchId && s.fiscal_year_id == activeFy.id && s.period_id == activeP.id && s.status === 'Submitted'
    ) || null;
}

// Enter Edit Mode for an already-Submitted report of the active period
function startEditSubmittedReport(subId) {
    const sub = appState.submissions.find(s => s.id == subId);
    if (!sub) return;

    const activeFy = appState.fiscalYears.find(f => f.is_current == 1) || appState.fiscalYears[0];
    const activeP = appState.periods.find(p => p.is_current == 1) || appState.periods[0];
    if (!activeFy || !activeP || sub.fiscal_year_id != activeFy.id || sub.period_id != activeP.id) {
        showToast('अघिल्ला अवधिका प्रतिवेदनहरू हेर्नका लागि मात्र (Read-Only) हुन्।', 'error');
        return;
    }

    appState.editingSubmissionId = sub.id;
    const targetTab = sub.entry_mode === 'freewriting' ? 'free-writing' : 'progress-entry';
    switchTab(targetTab);
}

// Cancel Edit Mode and return cleanly to locked submitted state
function cancelEditSubmittedReport() {
    appState.editingSubmissionId = null;
    resetFreeWritingForm();
    if (appState.activeTab === 'free-writing') {
        initFreeWritingForm();
    } else if (appState.activeTab === 'progress-entry') {
        initProgressEntryForm();
    }
}

// Read-Only Submission Detail View Modal (Accessible from both Admin & Branch Dashboards)
function openSubmissionViewModal(subId) {
    const sub = appState.submissions.find(s => s.id == subId);
    if (!sub) return;

    const isFree = sub.entry_mode === 'freewriting';
    const isSubmitted = sub.status === 'Submitted';

    document.getElementById('subViewTitle').innerText = `${sub.branch_name} — प्रगति विवरण`;

    const modeBadge = document.getElementById('subViewModeBadge');
    modeBadge.innerText = isFree ? 'खुला प्रतिवेदन (Free-Writing)' : 'ढाँचा अनुसार (Template)';
    modeBadge.className = `px-2.5 py-0.5 rounded-full text-xs font-bold ${isFree ? 'bg-indigo-100 text-indigo-800' : 'bg-blue-100 text-navy-800'}`;

    const statusBadge = document.getElementById('subViewStatusBadge');
    statusBadge.innerText = isSubmitted ? 'अन्तिम पेस भएको (Read-Only)' : 'मस्यौदा (Draft)';
    statusBadge.className = `px-2.5 py-0.5 rounded-full text-xs font-bold ${isSubmitted ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}`;

    document.getElementById('subViewMeta').innerText =
        `आर्थिक वर्ष: ${sub.fiscal_year_title} | प्रतिवेदन अवधि: ${sub.period_title} | पेस मिति: ${sub.submitted_at || '-'}`;

    let htmlParts = [];

    // 1. Template Mode Read-Only Table
    if (!isFree && sub.template_data && sub.template_data.length > 0) {
        const schema = appState.templates[sub.branch_id] || appState.templates['default'] || [];
        const totalSpent = sub.template_data.reduce((sum, r) => sum + (Number(r.expenditureRs) || 0), 0);

        const headers = schema.map(c => `<th class="p-2 border border-slate-300 bg-slate-100 text-xs font-bold text-slate-700">${escapeHtmlAttr(c.label)}</th>`).join('');
        const rows = sub.template_data.map((r, rIdx) => {
            const cells = schema.map(c => {
                let val = r[c.key];
                if (c.key === 'sn') val = rIdx + 1;
                if (c.key === 'expenditureRs' && val !== '' && val !== undefined && !isNaN(Number(val))) {
                    val = `रु. ${Number(val).toLocaleString('ne-NP')}`;
                }
                return `<td class="p-2 border border-slate-300 text-xs text-slate-700">${val !== undefined && String(val).trim() !== '' ? escapeHtmlAttr(val) : '-'}</td>`;
            }).join('');
            return `<tr class="even:bg-slate-50">${cells}</tr>`;
        }).join('');

        htmlParts.push(`
            <div class="space-y-2">
                <div class="flex justify-between items-center">
                    <div class="font-bold text-navy-800 text-sm">ढाँचा अनुसार प्रगति तालिका</div>
                    <div class="text-xs font-bold text-emerald-700">कुल खर्च रकम: रु. ${totalSpent.toLocaleString('ne-NP')}</div>
                </div>
                <div class="overflow-x-auto rounded border border-slate-300">
                    <table class="w-full border-collapse text-left">
                        <thead><tr>${headers}</tr></thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>
            </div>
        `);
    }

    // 2. Free-Writing Narrative Text (Read-Only)
    if (sub.free_writing_text && sub.free_writing_text.trim()) {
        htmlParts.push(`
            <div class="space-y-2">
                <div class="font-bold text-navy-800 text-sm">खुला प्रतिवेदन विवरण</div>
                <div class="bg-slate-50 border border-slate-300 rounded p-4 text-slate-800 text-sm leading-relaxed whitespace-pre-line">${escapeHtmlAttr(sub.free_writing_text)}</div>
            </div>
        `);
    }

    // 3. User-Created Custom Tables (Read-Only)
    if (sub.custom_tables && sub.custom_tables.length > 0) {
        sub.custom_tables.forEach((tbl, tIdx) => {
            const headers = (tbl.headers || []).map(h => `<th class="p-2 border border-slate-300 bg-slate-100 text-xs font-bold text-slate-700">${escapeHtmlAttr(h || '-')}</th>`).join('');
            const rows = (tbl.rows || []).map(r => {
                const cells = (tbl.headers || []).map((_, cIdx) => {
                    const val = r[cIdx];
                    return `<td class="p-2 border border-slate-300 text-xs text-slate-700">${val !== undefined && String(val).trim() !== '' ? escapeHtmlAttr(val) : '-'}</td>`;
                }).join('');
                return `<tr class="even:bg-slate-50">${cells}</tr>`;
            }).join('');

            htmlParts.push(`
                <div class="space-y-2">
                    <div class="font-bold text-navy-800 text-sm">${escapeHtmlAttr(tbl.title || `तालिका ${tIdx + 1}`)}</div>
                    <div class="overflow-x-auto rounded border border-slate-300">
                        <table class="w-full border-collapse text-left">
                            <thead><tr>${headers}</tr></thead>
                            <tbody>${rows}</tbody>
                        </table>
                    </div>
                </div>
            `);
        });
    }

    if (htmlParts.length === 0) {
        htmlParts.push('<div class="text-center py-8 text-slate-400 text-xs">कुनै विवरण उपलब्ध छैन।</div>');
    }

    document.getElementById('subViewBody').innerHTML = htmlParts.join('');
    document.getElementById('submissionViewModal').classList.remove('hidden');
    lucide.createIcons();
}

function closeSubmissionViewModal() {
    document.getElementById('submissionViewModal').classList.add('hidden');
}

function resetTemplateEntryForm(schema) {
    const activeSchema = schema || (appState.templates[appState.currentUser?.branch_id] || appState.templates['default'] || []);
    appState.entryRows = [createNewEntryRow(activeSchema, 1)];
    hideEntryValidationAlert();
    renderEntryTableRows(activeSchema);
}

// Independent Module 1: Branch Active Template Entry (1 submission per FY & Period; submitted can be edited)
function initProgressEntryForm() {
    if (!appState.currentUser || !appState.currentUser.branch_id) return;
    const branchId = appState.currentUser.branch_id;
    const branch = appState.branches.find(b => b.id == branchId) || appState.branches[0];

    const activeFy = appState.fiscalYears.find(f => f.is_current == 1) || appState.fiscalYears[0];
    const activeP = appState.periods.find(p => p.is_current == 1) || appState.periods[0];

    document.getElementById('entryActivePeriodName').innerText = `आ.व. ${activeFy?.title} - ${activeP?.title}`;
    document.getElementById('entryFormBranchTitle').innerText = `${branch.name} को सक्रिय अवधि फारम (${activeP?.title})`;

    const schema = appState.templates[branchId] || appState.templates['default'] || [];
    const headerRow = document.getElementById('entryTableHeader');
    headerRow.innerHTML = schema.map(c => `<th class="p-3">${c.label} ${c.required ? '<span class="text-red-500">*</span>' : ''}</th>`).join('') + '<th class="p-3 w-12">हटाउनुहोस्</th>';

    const lockBanner = document.getElementById('templateAlreadySubmittedBanner');
    const editBanner = document.getElementById('templateEditModeBanner');
    const formContainer = document.getElementById('entryContainerTemplate');
    const normalActions = document.getElementById('templateNormalActions');
    const editActions = document.getElementById('templateEditActions');

    hideEntryValidationAlert();

    const activeSubmitted = getActiveSubmittedForBranch(branchId);

    if (activeSubmitted) {
        const isEditingThis = appState.editingSubmissionId == activeSubmitted.id && (activeSubmitted.entry_mode || 'template') === 'template';
        if (isEditingThis) {
            // Edit Mode for this submitted Template report
            lockBanner.classList.add('hidden');
            editBanner.classList.remove('hidden');
            formContainer.classList.remove('hidden');
            normalActions.classList.add('hidden');
            editActions.classList.remove('hidden');

            appState.entryRows = (activeSubmitted.template_data && activeSubmitted.template_data.length > 0)
                ? JSON.parse(JSON.stringify(activeSubmitted.template_data))
                : [createNewEntryRow(schema, 1)];
            renderEntryTableRows(schema);
        } else {
            // Locked: A report is already submitted for this active FY & Period (either mode)
            const subModeText = activeSubmitted.entry_mode === 'freewriting' ? 'खुला प्रतिवेदन लेखन (Free-Writing)' : 'ढाँचा अनुसार प्रविष्टि (Template)';
            document.getElementById('templateSubmittedInfoText').innerText =
                `पेस माध्यम: ${subModeText} | पेस मिति: ${activeSubmitted.submitted_at || '-'}`;
            document.getElementById('btnTemplateViewSubmitted').onclick = () => openSubmissionViewModal(activeSubmitted.id);
            document.getElementById('btnTemplateEditSubmitted').onclick = () => startEditSubmittedReport(activeSubmitted.id);

            lockBanner.classList.remove('hidden');
            editBanner.classList.add('hidden');
            formContainer.classList.add('hidden');
            normalActions.classList.remove('hidden');
            editActions.classList.add('hidden');
        }
        lucide.createIcons();
        return;
    }

    // Normal Entry Mode (not submitted yet for this active period)
    appState.editingSubmissionId = null;
    lockBanner.classList.add('hidden');
    editBanner.classList.add('hidden');
    formContainer.classList.remove('hidden');
    normalActions.classList.remove('hidden');
    editActions.classList.add('hidden');

    const existingDraft = appState.submissions.find(
        s => s.branch_id == branchId && s.fiscal_year_id == activeFy.id && s.period_id == activeP.id && (s.entry_mode || 'template') === 'template' && s.status === 'Draft'
    );

    if (existingDraft && existingDraft.template_data && existingDraft.template_data.length > 0) {
        appState.entryRows = JSON.parse(JSON.stringify(existingDraft.template_data));
    } else if (appState.entryRows.length === 0) {
        appState.entryRows = [createNewEntryRow(schema, 1)];
    }

    renderEntryTableRows(schema);
}

function escapeHtmlAttr(val) {
    return String(val === null || val === undefined ? '' : val)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function showEntryValidationAlert(msg) {
    const box = document.getElementById('entryValidationAlert');
    const msgEl = document.getElementById('entryValidationMsg');
    if (box && msgEl) {
        msgEl.innerText = msg;
        box.classList.remove('hidden');
    }
}

function hideEntryValidationAlert() {
    const box = document.getElementById('entryValidationAlert');
    if (box) box.classList.add('hidden');
}

function createNewEntryRow(schema, snNum) {
    let row = { sn: snNum };
    schema.forEach(c => {
        if (c.key !== 'sn') row[c.key] = '';
    });
    return row;
}

function addEntryRow() {
    const branchId = appState.currentUser.branch_id || 1;
    const schema = appState.templates[branchId] || appState.templates['default'] || [];
    appState.entryRows.push(createNewEntryRow(schema, appState.entryRows.length + 1));
    renderEntryTableRows(schema);
}

function deleteEntryRow(index) {
    if (appState.entryRows.length <= 1) {
        showToast('कम्तिमा १ हरफ फारममा हुनु पर्छ।', 'error');
        return;
    }
    const branchId = appState.currentUser.branch_id || 1;
    const schema = appState.templates[branchId] || appState.templates['default'] || [];
    appState.entryRows.splice(index, 1);
    appState.entryRows.forEach((r, i) => r.sn = i + 1);
    renderEntryTableRows(schema);
}

function renderEntryTableRows(schema) {
    const tbody = document.getElementById('entryTableRows');
    tbody.innerHTML = '';

    let totalExpenditure = 0;

    appState.entryRows.forEach((row, rIdx) => {
        totalExpenditure += Number(row.expenditureRs) || 0;

        const tr = document.createElement('tr');
        tr.className = 'border-b border-slate-200';

        let cellsHtml = schema.map(c => {
            if (c.key === 'sn') return `<td class="p-3 font-bold text-center">${rIdx + 1}</td>`;
            const val = row[c.key] !== undefined && row[c.key] !== null ? row[c.key] : '';
            const isReq = !!c.required && !c.readOnly;
            return `
                <td class="p-2">
                    <input type="${c.type === 'number' || c.type === 'currency' ? 'number' : 'text'}" 
                           value="${escapeHtmlAttr(val)}" 
                           data-row="${rIdx}" 
                           data-col="${c.key}" 
                           data-required="${isReq ? '1' : '0'}"
                           ${isReq ? 'required' : ''}
                           oninput="updateEntryCell(${rIdx}, '${c.key}', this.value, this)" 
                           class="entry-cell-input w-full border border-slate-300 rounded p-1.5 text-xs focus:ring-2 focus:ring-navy-800 transition" 
                           placeholder="${escapeHtmlAttr(c.label)}${isReq ? ' *' : ''}">
                </td>
            `;
        }).join('');

        cellsHtml += `
            <td class="p-2 text-center">
                <button type="button" onclick="deleteEntryRow(${rIdx})" class="text-red-500 hover:text-red-700 p-1">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
            </td>
        `;

        tr.innerHTML = cellsHtml;
        tbody.appendChild(tr);
    });

    document.getElementById('entryTotalExpenditure').innerText = `रु. ${totalExpenditure.toLocaleString('ne-NP')}`;
    lucide.createIcons();
}

function updateEntryCell(rIdx, colKey, val, inputEl) {
    appState.entryRows[rIdx][colKey] = val;

    if (inputEl && String(val).trim() !== '') {
        inputEl.classList.remove('border-red-500', 'bg-red-50', 'ring-2', 'ring-red-400');
        inputEl.classList.add('border-slate-300');
    }

    // Hide validation alert automatically once no highlighted invalid cells remain
    const remainingInvalid = document.querySelectorAll('#entryTableRows input.border-red-500');
    if (remainingInvalid.length === 0) {
        hideEntryValidationAlert();
    }

    let total = 0;
    appState.entryRows.forEach(r => total += Number(r.expenditureRs) || 0);
    document.getElementById('entryTotalExpenditure').innerText = `रु. ${total.toLocaleString('ne-NP')}`;
}

// Validate all required (अनिवार्य) columns across all rows before Final Submit
function validateRequiredEntryColumns(schema) {
    const requiredCols = schema.filter(c => c.required && c.key !== 'sn' && !c.readOnly);

    // Clear previous error styling
    document.querySelectorAll('#entryTableRows input.entry-cell-input').forEach(inp => {
        inp.classList.remove('border-red-500', 'bg-red-50', 'ring-2', 'ring-red-400');
        inp.classList.add('border-slate-300');
    });

    if (requiredCols.length === 0) {
        return { valid: true, errors: [], firstInvalidInput: null };
    }

    if (!appState.entryRows || appState.entryRows.length === 0) {
        return {
            valid: false,
            errors: ['कम्तिमा १ हरफमा अनिवार्य (*) विवरण प्रविष्टि गर्नुपर्छ।'],
            firstInvalidInput: null
        };
    }

    const errors = [];
    let firstInvalidInput = null;

    appState.entryRows.forEach((row, rIdx) => {
        const missingLabels = [];
        requiredCols.forEach(col => {
            const val = row[col.key];
            const isEmpty = val === null || val === undefined || String(val).trim() === '';
            if (isEmpty) {
                missingLabels.push(col.label);
                const inp = document.querySelector(`#entryTableRows input[data-row="${rIdx}"][data-col="${col.key}"]`);
                if (inp) {
                    inp.classList.remove('border-slate-300');
                    inp.classList.add('border-red-500', 'bg-red-50', 'ring-2', 'ring-red-400');
                    if (!firstInvalidInput) firstInvalidInput = inp;
                }
            }
        });

        if (missingLabels.length > 0) {
            errors.push(`हरफ ${rIdx + 1}: ${missingLabels.join(', ')}`);
        }
    });

    return {
        valid: errors.length === 0,
        errors,
        firstInvalidInput
    };
}

// =========================================================================
// INDEPENDENT MODULE 2: FREE-WRITING MODE (Free Text Box OR Custom Tables)
// =========================================================================

function showFreeValidationAlert(msg) {
    const box = document.getElementById('freeValidationAlert');
    const msgEl = document.getElementById('freeValidationMsg');
    if (box && msgEl) {
        msgEl.innerText = msg;
        box.classList.remove('hidden');
    }
}

function hideFreeValidationAlert() {
    const box = document.getElementById('freeValidationAlert');
    if (box) box.classList.add('hidden');
}

function resetFreeWritingForm() {
    const textArea = document.getElementById('freeWritingTextArea');
    if (textArea) textArea.value = '';

    const titleInput = document.getElementById('newCustomTableTitle');
    if (titleInput) titleInput.value = '';

    const colsInput = document.getElementById('newCustomTableCols');
    if (colsInput) colsInput.value = '4';

    const rowsInput = document.getElementById('newCustomTableRows');
    if (rowsInput) rowsInput.value = '3';

    appState.customTables = [];
    hideFreeValidationAlert();
    renderCustomFreeTables();
}

function initFreeWritingForm() {
    if (!appState.currentUser || !appState.currentUser.branch_id) return;
    const branchId = appState.currentUser.branch_id;
    const activeFy = appState.fiscalYears.find(f => f.is_current == 1) || appState.fiscalYears[0];
    const activeP = appState.periods.find(p => p.is_current == 1) || appState.periods[0];

    const periodLabel = document.getElementById('freeActivePeriodName');
    if (periodLabel) periodLabel.innerText = `आ.व. ${activeFy?.title} - ${activeP?.title}`;

    const lockBanner = document.getElementById('freeAlreadySubmittedBanner');
    const editBanner = document.getElementById('freeEditModeBanner');
    const workspace = document.getElementById('freeWritingWorkspace');
    const normalActions = document.getElementById('freeNormalActions');
    const editActions = document.getElementById('freeEditActions');

    hideFreeValidationAlert();

    const activeSubmitted = getActiveSubmittedForBranch(branchId);

    if (activeSubmitted) {
        const isEditingThis = appState.editingSubmissionId == activeSubmitted.id && activeSubmitted.entry_mode === 'freewriting';
        if (isEditingThis) {
            // Edit Mode for this submitted Free-Writing report
            lockBanner.classList.add('hidden');
            editBanner.classList.remove('hidden');
            workspace.classList.remove('hidden');
            normalActions.classList.add('hidden');
            editActions.classList.remove('hidden');

            const textArea = document.getElementById('freeWritingTextArea');
            textArea.value = activeSubmitted.free_writing_text || '';
            appState.customTables = JSON.parse(JSON.stringify(activeSubmitted.custom_tables || []));

            const hasText = !!(activeSubmitted.free_writing_text && activeSubmitted.free_writing_text.trim());
            const hasTables = appState.customTables.length > 0;
            if (hasText && hasTables) setFreeSubMode('both', false);
            else if (hasTables) setFreeSubMode('table', false);
            else setFreeSubMode('text', false);

            renderCustomFreeTables();
        } else {
            // Locked: A report is already submitted for this active FY & Period (either mode)
            const subModeText = activeSubmitted.entry_mode === 'freewriting' ? 'खुला प्रतिवेदन लेखन (Free-Writing)' : 'ढाँचा अनुसार प्रविष्टि (Template)';
            document.getElementById('freeSubmittedInfoText').innerText =
                `पेस माध्यम: ${subModeText} | पेस मिति: ${activeSubmitted.submitted_at || '-'}`;
            document.getElementById('btnFreeViewSubmitted').onclick = () => openSubmissionViewModal(activeSubmitted.id);
            document.getElementById('btnFreeEditSubmitted').onclick = () => startEditSubmittedReport(activeSubmitted.id);

            lockBanner.classList.remove('hidden');
            editBanner.classList.add('hidden');
            workspace.classList.add('hidden');
            normalActions.classList.remove('hidden');
            editActions.classList.add('hidden');
        }
        lucide.createIcons();
        return;
    }

    // Normal Entry Mode (not submitted yet for this active period)
    appState.editingSubmissionId = null;
    lockBanner.classList.add('hidden');
    editBanner.classList.add('hidden');
    workspace.classList.remove('hidden');
    normalActions.classList.remove('hidden');
    editActions.classList.add('hidden');

    const existingDraft = appState.submissions.find(
        s => s.branch_id == branchId && s.fiscal_year_id == activeFy.id && s.period_id == activeP.id && s.entry_mode === 'freewriting' && s.status === 'Draft'
    );

    const textArea = document.getElementById('freeWritingTextArea');
    if (existingDraft) {
        textArea.value = existingDraft.free_writing_text || '';
        appState.customTables = JSON.parse(JSON.stringify(existingDraft.custom_tables || []));

        const hasText = !!(existingDraft.free_writing_text && existingDraft.free_writing_text.trim());
        const hasTables = appState.customTables.length > 0;
        if (hasText && hasTables) setFreeSubMode('both', false);
        else if (hasTables) setFreeSubMode('table', false);
        else setFreeSubMode('text', false);
    } else {
        setFreeSubMode(appState.freeSubMode || 'text', false);
    }

    renderCustomFreeTables();
}

function setFreeSubMode(mode, autoCreateStarter = true) {
    appState.freeSubMode = mode;
    hideFreeValidationAlert();

    const btnText = document.getElementById('btnFreeSubText');
    const btnTable = document.getElementById('btnFreeSubTable');
    const btnBoth = document.getElementById('btnFreeSubBoth');
    const textCard = document.getElementById('freeTextEditorCard');
    const tableCard = document.getElementById('freeCustomTableCard');

    const activeCls = 'px-4 py-2 rounded-lg font-bold text-xs text-white bg-navy-800 flex items-center space-x-1.5 transition';
    const inactiveCls = 'px-4 py-2 rounded-lg font-bold text-xs text-slate-700 bg-slate-200 hover:bg-slate-300 flex items-center space-x-1.5 transition';

    if (btnText) btnText.className = mode === 'text' ? activeCls : inactiveCls;
    if (btnTable) btnTable.className = mode === 'table' ? activeCls : inactiveCls;
    if (btnBoth) btnBoth.className = mode === 'both' ? activeCls : inactiveCls;

    if (mode === 'text') {
        textCard.classList.remove('hidden');
        tableCard.classList.add('hidden');
    } else if (mode === 'table') {
        textCard.classList.add('hidden');
        tableCard.classList.remove('hidden');
        // Provide a ready-to-edit starter table when user explicitly clicks Custom Table mode
        if (autoCreateStarter && appState.customTables.length === 0) {
            appState.customTables.push({
                title: 'प्रगति विवरण तालिका १',
                headers: ['क्र.सं.', 'विवरण / शीर्षक', 'परिमाण / उपलब्धि', 'कैफियत'],
                rows: [
                    ['१', '', '', ''],
                    ['२', '', '', '']
                ]
            });
            renderCustomFreeTables();
        }
    } else {
        textCard.classList.remove('hidden');
        tableCard.classList.remove('hidden');
        renderCustomFreeTables();
    }

    lucide.createIcons();
}

function createCustomFreeTable() {
    const titleInput = document.getElementById('newCustomTableTitle');
    const colsInput = document.getElementById('newCustomTableCols');
    const rowsInput = document.getElementById('newCustomTableRows');

    const colCount = Math.max(1, Math.min(15, parseInt(colsInput.value, 10) || 4));
    const rowCount = Math.max(1, Math.min(50, parseInt(rowsInput.value, 10) || 3));
    const title = titleInput.value.trim() || `प्रगति विवरण तालिका ${appState.customTables.length + 1}`;

    const headers = [];
    for (let c = 0; c < colCount; c++) {
        headers.push(c === 0 ? 'क्र.सं.' : `स्तम्भ ${c + 1}`);
    }

    const rows = [];
    for (let r = 0; r < rowCount; r++) {
        const row = [];
        for (let c = 0; c < colCount; c++) {
            row.push(c === 0 ? String(r + 1) : '');
        }
        rows.push(row);
    }

    appState.customTables.push({ title, headers, rows });
    titleInput.value = '';
    hideFreeValidationAlert();
    renderCustomFreeTables();
    showToast(`नयाँ तालिका (${colCount} स्तम्भ × ${rowCount} हरफ) सिर्जना गरियो!`);
}

function renderCustomFreeTables() {
    const container = document.getElementById('customTablesList');
    if (!container) return;

    if (appState.customTables.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8 bg-slate-50 rounded border border-dashed border-slate-300 text-slate-500 text-xs">
                कुनै तालिका बनाइएको छैन। माथिको बक्सबाट स्तम्भ र हरफ संख्या राखेर <strong>"नयाँ तालिका बनाउनुहोस्"</strong> मा क्लिक गर्नुहोस्।
            </div>
        `;
        return;
    }

    container.innerHTML = appState.customTables.map((tbl, tIdx) => {
        const headerInputs = tbl.headers.map((h, cIdx) => `
            <th class="p-2 border border-slate-300 bg-slate-100 min-w-[130px]">
                <div class="flex items-center space-x-1">
                    <input type="text"
                           value="${escapeHtmlAttr(h)}"
                           oninput="updateCustomTableHeader(${tIdx}, ${cIdx}, this.value)"
                           class="w-full bg-white border border-slate-300 rounded px-2 py-1 text-xs font-bold text-navy-800 focus:ring-2 focus:ring-navy-800"
                           placeholder="स्तम्भ नाम">
                    ${tbl.headers.length > 1 ? `
                        <button type="button" onclick="deleteCustomTableColumn(${tIdx}, ${cIdx})" title="स्तम्भ हटाउनुहोस्" class="text-red-500 hover:text-red-700 font-bold text-xs px-1">×</button>
                    ` : ''}
                </div>
            </th>
        `).join('');

        const bodyRows = tbl.rows.map((row, rIdx) => {
            const cells = tbl.headers.map((_, cIdx) => `
                <td class="p-1.5 border border-slate-300">
                    <input type="text"
                           value="${escapeHtmlAttr(row[cIdx] !== undefined ? row[cIdx] : '')}"
                           oninput="updateCustomTableCell(${tIdx}, ${rIdx}, ${cIdx}, this.value)"
                           class="w-full border border-slate-200 rounded p-1.5 text-xs focus:ring-2 focus:ring-navy-800"
                           placeholder="...">
                </td>
            `).join('');

            return `
                <tr class="hover:bg-slate-50">
                    ${cells}
                    <td class="p-1.5 border border-slate-300 text-center w-10">
                        <button type="button" onclick="deleteCustomTableRow(${tIdx}, ${rIdx})" title="हरफ हटाउनुहोस्" class="text-red-500 hover:text-red-700 p-1">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        return `
            <div class="border border-slate-300 rounded p-4 space-y-3 bg-white">
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <div class="flex items-center space-x-2 flex-1 min-w-[220px]">
                        <span class="text-xs font-extrabold text-navy-800 bg-blue-50 px-2 py-1 rounded">तालिका ${tIdx + 1}</span>
                        <input type="text"
                               value="${escapeHtmlAttr(tbl.title || '')}"
                               oninput="updateCustomTableTitle(${tIdx}, this.value)"
                               class="flex-1 border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm font-bold text-slate-800 focus:ring-2 focus:ring-navy-800"
                               placeholder="तालिकाको शीर्षक लेख्नुहोस्...">
                    </div>
                    <div class="flex items-center space-x-2">
                        <button type="button" onclick="addCustomTableColumn(${tIdx})" class="bg-blue-50 hover:bg-blue-100 text-navy-800 font-bold px-3 py-1.5 rounded-lg text-xs flex items-center space-x-1">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>स्तम्भ थप्नुहोस्</span>
                        </button>
                        <button type="button" onclick="addCustomTableRow(${tIdx})" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold px-3 py-1.5 rounded-lg text-xs flex items-center space-x-1">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>हरफ थप्नुहोस्</span>
                        </button>
                        <button type="button" onclick="deleteCustomFreeTable(${tIdx})" class="bg-red-50 hover:bg-red-100 text-red-700 font-bold px-3 py-1.5 rounded-lg text-xs">
                            तालिका हटाउनुहोस्
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-lg border border-slate-300">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr>
                                ${headerInputs}
                                <th class="p-2 border border-slate-300 bg-slate-100 text-center w-10">कार्य</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${bodyRows}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
    }).join('');

    lucide.createIcons();
}

function updateCustomTableTitle(tIdx, val) {
    if (appState.customTables[tIdx]) appState.customTables[tIdx].title = val;
}

function updateCustomTableHeader(tIdx, cIdx, val) {
    if (appState.customTables[tIdx]) appState.customTables[tIdx].headers[cIdx] = val;
}

function updateCustomTableCell(tIdx, rIdx, cIdx, val) {
    if (appState.customTables[tIdx] && appState.customTables[tIdx].rows[rIdx]) {
        appState.customTables[tIdx].rows[rIdx][cIdx] = val;
        if (String(val).trim() !== '') hideFreeValidationAlert();
    }
}

function addCustomTableColumn(tIdx) {
    const tbl = appState.customTables[tIdx];
    if (!tbl) return;
    tbl.headers.push(`स्तम्भ ${tbl.headers.length + 1}`);
    tbl.rows.forEach(r => r.push(''));
    renderCustomFreeTables();
}

function deleteCustomTableColumn(tIdx, cIdx) {
    const tbl = appState.customTables[tIdx];
    if (!tbl || tbl.headers.length <= 1) {
        showToast('तालिकामा कम्तिमा १ स्तम्भ हुनुपर्छ।', 'error');
        return;
    }
    tbl.headers.splice(cIdx, 1);
    tbl.rows.forEach(r => r.splice(cIdx, 1));
    renderCustomFreeTables();
}

function addCustomTableRow(tIdx) {
    const tbl = appState.customTables[tIdx];
    if (!tbl) return;
    const newRow = tbl.headers.map((_, cIdx) => (cIdx === 0 && tbl.headers[0].includes('क्र.सं') ? String(tbl.rows.length + 1) : ''));
    tbl.rows.push(newRow);
    renderCustomFreeTables();
}

function deleteCustomTableRow(tIdx, rIdx) {
    const tbl = appState.customTables[tIdx];
    if (!tbl) return;
    if (tbl.rows.length <= 1) {
        showToast('तालिकामा कम्तिमा १ हरफ हुनुपर्छ।', 'error');
        return;
    }
    tbl.rows.splice(rIdx, 1);
    renderCustomFreeTables();
}

function deleteCustomFreeTable(tIdx) {
    if (!confirm('के तपाईं यो तालिका हटाउन चाहनुहुन्छ?')) return;
    appState.customTables.splice(tIdx, 1);
    renderCustomFreeTables();
}

// AJAX Submission Save Handler for Independent Modules ('template' vs 'freewriting')
async function saveProgressSubmission(statusToSet, entryMode = 'template') {
    const branch = appState.branches.find(b => b.id == appState.currentUser.branch_id) || appState.branches[0];
    const activeFy = appState.fiscalYears.find(f => f.is_current == 1) || appState.fiscalYears[0];
    const activeP = appState.periods.find(p => p.is_current == 1) || appState.periods[0];
    const isEditing = !!appState.editingSubmissionId;

    // Client-side guard: prevent duplicate submission for the same FY & Period (unless explicitly editing)
    const activeSubmitted = getActiveSubmittedForBranch(branch.id);
    if (activeSubmitted && (!isEditing || appState.editingSubmissionId != activeSubmitted.id)) {
        const msg = 'यस आर्थिक वर्ष र प्रतिवेदन अवधिको रिपोर्ट पहिले नै पेस भइसकेको छ। परिवर्तन गर्नुपरेमा पेस गरिएको विवरण सम्पादन (Edit) गर्नुहोस्।';
        showToast(msg, 'error');
        await loadAppData(true);
        return;
    }

    let payload = {
        id: isEditing ? appState.editingSubmissionId : null,
        is_edit: isEditing,
        branch_id: branch.id,
        branch_name: branch.name,
        fiscal_year_id: activeFy.id,
        fiscal_year_title: activeFy.title,
        period_id: activeP.id,
        period_title: activeP.title,
        entry_mode: entryMode,
        status: isEditing ? 'Submitted' : statusToSet,
        template_data: [],
        free_writing_text: '',
        custom_tables: []
    };

    if (entryMode === 'template') {
        const schema = appState.templates[branch.id] || appState.templates['default'] || [];

        // Enforce Required (अनिवार्य) Columns on Final Submit / Update for Template Mode
        if (payload.status === 'Submitted') {
            const validation = validateRequiredEntryColumns(schema);
            if (!validation.valid) {
                const msg = `अनिवार्य (*) स्तम्भहरू नभरिएसम्म पेस गर्न मिल्दैन — ${validation.errors.join(' | ')}`;
                showEntryValidationAlert(msg);
                showToast('कृपया सबै अनिवार्य (*) स्तम्भहरू भरेर मात्र पेस गर्नुहोस्!', 'error');
                if (validation.firstInvalidInput) {
                    validation.firstInvalidInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    validation.firstInvalidInput.focus();
                }
                return;
            }
            hideEntryValidationAlert();
        }

        payload.template_data = appState.entryRows;
    } else {
        // Independent Free-Writing Mode: Text Only, Custom Table Only, or Both
        const subMode = appState.freeSubMode || 'text';
        const rawText = document.getElementById('freeWritingTextArea').value || '';
        const textToSave = (subMode === 'text' || subMode === 'both') ? rawText : '';
        const tablesToSave = (subMode === 'table' || subMode === 'both') ? appState.customTables : [];

        if (payload.status === 'Submitted') {
            const hasText = textToSave.trim() !== '';
            const hasTableData = tablesToSave.some(tbl =>
                (tbl.rows || []).some(r => r.some(cell => cell !== null && cell !== undefined && String(cell).trim() !== ''))
            );

            if (subMode === 'text' && !hasText) {
                const msg = 'पेस गर्न कृपया खुला लेखन बक्समा प्रतिवेदन विवरण लेख्नुहोस्।';
                showFreeValidationAlert(msg);
                showToast(msg, 'error');
                document.getElementById('freeWritingTextArea').focus();
                return;
            }
            if (subMode === 'table' && !hasTableData) {
                const msg = 'पेस गर्न कृपया कम्तिमा एउटा तालिकामा विवरण प्रविष्टि गर्नुहोस्।';
                showFreeValidationAlert(msg);
                showToast(msg, 'error');
                return;
            }
            if (subMode === 'both' && !hasText && !hasTableData) {
                const msg = 'पेस गर्न कृपया खुला लेखन बक्स वा आफ्नै तालिकामा विवरण प्रविष्टि गर्नुहोस्।';
                showFreeValidationAlert(msg);
                showToast(msg, 'error');
                return;
            }
            hideFreeValidationAlert();
        }

        payload.free_writing_text = textToSave;
        payload.custom_tables = tablesToSave;
    }

    try {
        const response = await fetch('api/data.php?action=save_submission', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const res = await response.json();
        if (res.success) {
            if (entryMode === 'template') {
                hideEntryValidationAlert();
            } else {
                hideFreeValidationAlert();
            }

            const label = entryMode === 'freewriting' ? 'खुला प्रतिवेदन' : 'ढाँचा प्रगति विवरण';
            if (isEditing) {
                showToast('पेस गरिएको प्रतिवेदन सफलतापूर्वक अद्यावधिक (Update) गरियो!');
            } else {
                showToast(statusToSet === 'Submitted' ? `${label} सफलतापूर्वक पेस भयो!` : `${label} मस्यौदा सुरक्षित गरियो।`);
            }

            // After successful Final Submit or Update, exit edit mode & reset textboxes cleanly
            if (payload.status === 'Submitted') {
                appState.editingSubmissionId = null;
                if (entryMode === 'freewriting') {
                    resetFreeWritingForm();
                } else {
                    const schema = appState.templates[branch.id] || appState.templates['default'] || [];
                    resetTemplateEntryForm(schema);
                }
            }

            await loadAppData(true);
        } else {
            const errMsg = res.message || 'विवरण अपूरो भएकोले पेस गर्न मिलेन!';
            if (entryMode === 'template') showEntryValidationAlert(errMsg);
            else showFreeValidationAlert(errMsg);
            showToast(errMsg, 'error');
            if (res.already_submitted) {
                appState.editingSubmissionId = null;
                await loadAppData(true);
            }
        }
    } catch (e) {
        console.error('Save submission failed:', e);
        showToast('डाटा सुरक्षित गर्न असफल भयो!', 'error');
    }
}

// Requirement 2: Same-Page Branch Add/Edit Modal Handlers
function renderBranchList() {
    const tbody = document.getElementById('branchTableBody');
    tbody.innerHTML = appState.branches.map((b, i) => `
        <tr class="border-b border-slate-100 hover:bg-slate-50">
            <td class="p-3">${i + 1}</td>
            <td class="p-3 font-bold">${b.code}</td>
            <td class="p-3 font-bold text-navy-800">${b.name}</td>
            <td class="p-3">${b.head}</td>
            <td class="p-3 text-xs">${b.phone}</td>
            <td class="p-3"><span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">${b.status}</span></td>
            <td class="p-3 flex space-x-1">
                <button type="button" onclick="editBranch(${b.id})" class="bg-slate-200 hover:bg-slate-300 text-slate-800 px-2 py-1 rounded text-xs font-bold">सम्पादन</button>
                <button type="button" onclick="deleteBranch(${b.id})" class="bg-red-100 hover:bg-red-200 text-red-700 px-2 py-1 rounded text-xs font-bold">हटाउनुहोस्</button>
            </td>
        </tr>
    `).join('');

    // Keep Broadcast Alert target branch dropdown synced
    const alertBranchSelect = document.getElementById('alertTargetBranch');
    if (alertBranchSelect) {
        const prevVal = alertBranchSelect.value || 'ALL';
        alertBranchSelect.innerHTML = '<option value="ALL">सबै शाखाहरू</option>' +
            appState.branches.map(b => `<option value="${b.id}">${b.name}</option>`).join('');
        if ([...alertBranchSelect.options].some(o => o.value === prevVal)) {
            alertBranchSelect.value = prevVal;
        }
    }
}

function openBranchModal(branch = null) {
    document.getElementById('branchEditId').value = branch ? branch.id : '';
    document.getElementById('branchCodeInput').value = branch ? branch.code : '';
    document.getElementById('branchNameInput').value = branch ? branch.name : '';
    document.getElementById('branchHeadInput').value = branch ? branch.head : '';
    document.getElementById('branchPhoneInput').value = branch ? branch.phone : '';
    document.getElementById('branchEmailInput').value = branch ? branch.email : '';
    document.getElementById('branchModalTitle').innerText = branch ? 'शाखा विवरण सम्पादन गर्नुहोस्' : 'नयाँ शाखा थप्नुहोस्';
    document.getElementById('branchModal').classList.remove('hidden');
}

function closeBranchModal() {
    document.getElementById('branchModal').classList.add('hidden');
}

function editBranch(id) {
    const branch = appState.branches.find(b => b.id == id);
    if (branch) openBranchModal(branch);
}

async function deleteBranch(id) {
    if (!confirm('के तपाईं यो शाखा हटाउन चाहनुहुन्छ?')) return;
    try {
        const response = await fetch('api/data.php?action=delete_branch', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const res = await response.json();
        if (res.success) {
            await loadAppData(true);
            showToast('शाखा सफलतापूर्वक हटाइयो।');
        }
    } catch (e) {
        console.error('Error deleting branch:', e);
        showToast('शाखा हटाउन असफल भयो!', 'error');
    }
}

async function handleBranchSubmit(event) {
    event.preventDefault();
    const id = document.getElementById('branchEditId').value;
    const code = document.getElementById('branchCodeInput').value;
    const name = document.getElementById('branchNameInput').value;
    const head = document.getElementById('branchHeadInput').value;
    const phone = document.getElementById('branchPhoneInput').value;
    const email = document.getElementById('branchEmailInput').value;

    try {
        const response = await fetch('api/data.php?action=save_branch', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id || null, code, name, head, phone, email, status: 'Active' })
        });
        const res = await response.json();
        if (res.success) {
            closeBranchModal();
            await loadAppData(true);
            showToast(id ? 'शाखा विवरण सफलतापूर्वक अपडेट गरियो!' : 'नयाँ शाखा सफलतापूर्वक थपियो!');
        }
    } catch (e) {
        console.error('Error saving branch:', e);
        showToast('शाखा सुरक्षित गर्न असफल भयो!', 'error');
    }
}

// Requirement 3: Fiscal Year & Dynamic Period Tailwind Popup Modals
function renderFiscalYearList() {
    const fyBody = document.getElementById('fyTableBody');
    fyBody.innerHTML = appState.fiscalYears.map((f, i) => `
        <tr class="border-b border-slate-100 hover:bg-slate-50">
            <td class="p-3">${i + 1}</td>
            <td class="p-3 font-bold text-navy-800">${f.title}</td>
            <td class="p-3">
                <span class="px-2 py-0.5 rounded-full text-xs font-bold ${f.is_current == 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'}">
                    ${f.is_current == 1 ? 'सक्रिय' : 'निष्क्रिय'}
                </span>
            </td>
            <td class="p-3 flex space-x-1">
                ${f.is_current == 1 ? '<span class="text-xs text-emerald-600 font-bold">चालू</span>' : `
                    <button type="button" onclick="toggleActiveFy(${f.id})" class="bg-emerald-600 hover:bg-emerald-700 text-white px-2 py-1 rounded text-xs font-bold">सक्रिय बनाउनुहोस्</button>
                `}
                <button type="button" onclick="openFyModal(${f.id})" class="bg-slate-200 hover:bg-slate-300 text-slate-800 px-2 py-1 rounded text-xs font-bold">सम्पादन</button>
                <button type="button" onclick="deleteFiscalYear(${f.id})" class="bg-red-100 hover:bg-red-200 text-red-700 px-2 py-1 rounded text-xs font-bold">हटाउनुहोस्</button>
            </td>
        </tr>
    `).join('');

    const pBody = document.getElementById('periodTableBody');
    pBody.innerHTML = appState.periods.map(p => `
        <tr class="border-b border-slate-100 hover:bg-slate-50">
            <td class="p-3 text-xs">${p.type}</td>
            <td class="p-3 font-bold">${p.title}</td>
            <td class="p-3">
                <span class="px-2 py-0.5 rounded-full text-xs font-bold ${p.is_current == 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'}">
                    ${p.is_current == 1 ? 'सक्रिय' : 'निष्क्रिय'}
                </span>
            </td>
            <td class="p-3 flex space-x-1">
                ${p.is_current == 1 ? '<span class="text-xs text-emerald-600 font-bold">सक्रिय खुल्ला</span>' : `
                    <button type="button" onclick="toggleActivePeriod(${p.id})" class="bg-emerald-600 hover:bg-emerald-700 text-white px-2 py-1 rounded text-xs font-bold">सक्रिय बनाउनुहोस्</button>
                `}
                <button type="button" onclick="openPeriodModal(${p.id})" class="bg-slate-200 hover:bg-slate-300 text-slate-800 px-2 py-1 rounded text-xs font-bold">सम्पादन</button>
                <button type="button" onclick="deletePeriod(${p.id})" class="bg-red-100 hover:bg-red-200 text-red-700 px-2 py-1 rounded text-xs font-bold">हटाउनुहोस्</button>
            </td>
        </tr>
    `).join('');
}

// Fiscal Year Tailwind Popup Modal Handlers
function openFyModal(id = null) {
    const fy = id ? appState.fiscalYears.find(f => f.id == id) : null;
    document.getElementById('fyEditId').value = fy ? fy.id : '';
    document.getElementById('fyTitleInput').value = fy ? fy.title : '';
    document.getElementById('fyModalTitle').innerText = fy ? 'आर्थिक वर्ष सम्पादन गर्नुहोस्' : 'नयाँ आर्थिक वर्ष थप्नुहोस्';
    document.getElementById('fyModal').classList.remove('hidden');
}

function closeFyModal() {
    document.getElementById('fyModal').classList.add('hidden');
}

async function handleFySubmit(event) {
    event.preventDefault();
    const id = document.getElementById('fyEditId').value;
    const title = document.getElementById('fyTitleInput').value;

    try {
        const response = await fetch('api/data.php?action=save_fiscal_year', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id || null, title })
        });
        const res = await response.json();
        if (res.success) {
            closeFyModal();
            await loadAppData(true);
            showToast(id ? 'आर्थिक वर्ष सफलतापूर्वक अपडेट गरियो!' : 'नयाँ आर्थिक वर्ष थपियो!');
        }
    } catch (e) {
        console.error('Error saving FY:', e);
        showToast('आर्थिक वर्ष सुरक्षित गर्न असफल भयो!', 'error');
    }
}

async function toggleActiveFy(id) {
    try {
        const response = await fetch('api/data.php?action=toggle_active_fy', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const res = await response.json();
        if (res.success) {
            await loadAppData(true);
            showToast('सक्रिय आर्थिक वर्ष परिवर्तन गरियो!');
        }
    } catch (e) {
        console.error('Error toggling FY:', e);
        showToast('सक्रिय अवस्था परिवर्तन गर्न असफल भयो!', 'error');
    }
}

async function deleteFiscalYear(id) {
    if (!confirm('के तपाईं यो आर्थिक वर्ष हटाउन चाहनुहुन्छ?')) return;
    try {
        const response = await fetch('api/data.php?action=delete_fiscal_year', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const res = await response.json();
        if (res.success) {
            await loadAppData(true);
            showToast('आर्थिक वर्ष सफलतापूर्वक हटाइयो।');
        }
    } catch (e) {
        console.error('Error deleting FY:', e);
        showToast('आर्थिक वर्ष हटाउन असफल भयो!', 'error');
    }
}

// Period Tailwind Popup Modal Handlers
function openPeriodModal(id = null) {
    const period = id ? appState.periods.find(p => p.id == id) : null;
    document.getElementById('periodEditId').value = period ? period.id : '';
    document.getElementById('periodTitleInput').value = period ? period.title : '';
    document.getElementById('periodTypeInput').value = period ? period.type : '३ महिने (त्रैमासिक)';
    document.getElementById('periodDeadlineInput').value = period ? period.deadline : '';
    document.getElementById('periodModalTitle').innerText = period ? 'प्रतिवेदन अवधि सम्पादन गर्नुहोस्' : 'नयाँ प्रतिवेदन अवधि थप्नुहोस्';
    document.getElementById('periodModal').classList.remove('hidden');
}

function closePeriodModal() {
    document.getElementById('periodModal').classList.add('hidden');
}

async function handlePeriodSubmit(event) {
    event.preventDefault();
    const id = document.getElementById('periodEditId').value;
    const title = document.getElementById('periodTitleInput').value;
    const type = document.getElementById('periodTypeInput').value;
    const deadline = document.getElementById('periodDeadlineInput').value;

    try {
        const response = await fetch('api/data.php?action=save_period', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id || null, title, type, deadline })
        });
        const res = await response.json();
        if (res.success) {
            closePeriodModal();
            await loadAppData(true);
            showToast(id ? 'प्रतिवेदन अवधि सफलतापूर्वक अपडेट गरियो!' : 'नयाँ प्रतिवेदन अवधि थपियो!');
        }
    } catch (e) {
        console.error('Error saving period:', e);
        showToast('प्रतिवेदन अवधि सुरक्षित गर्न असफल भयो!', 'error');
    }
}

async function toggleActivePeriod(id) {
    try {
        const response = await fetch('api/data.php?action=toggle_active_period', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const res = await response.json();
        if (res.success) {
            await loadAppData(true);
            showToast('सक्रिय प्रतिवेदन अवधि परिवर्तन गरियो!');
        }
    } catch (e) {
        console.error('Error toggling period:', e);
        showToast('सक्रिय अवधि परिवर्तन गर्न असफल भयो!', 'error');
    }
}

async function deletePeriod(id) {
    if (!confirm('के तपाईं यो अवधि हटाउन चाहनुहुन्छ?')) return;
    try {
        const response = await fetch('api/data.php?action=delete_period', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const res = await response.json();
        if (res.success) {
            await loadAppData(true);
            showToast('प्रतिवेदन अवधि सफलतापूर्वक हटाइयो।');
        }
    } catch (e) {
        console.error('Error deleting period:', e);
        showToast('प्रतिवेदन अवधि हटाउन असफल भयो!', 'error');
    }
}

// Template Builder & Alerts Helper
function renderTemplateBuilder() {
    const select = document.getElementById('templateBranchSelect');
    const prevVal = select.value || 'default';
    select.innerHTML = '<option value="default">ग्लोबल डिफल्ट ढाँचा (Default Schema)</option>' + 
        appState.branches.map(b => `<option value="${b.id}">${b.name}</option>`).join('');
    if ([...select.options].some(o => o.value === prevVal)) {
        select.value = prevVal;
    }
    loadBranchTemplate();
}

function loadBranchTemplate() {
    const bId = document.getElementById('templateBranchSelect').value;
    const isIndividualBranch = bId !== 'default';
    const actionHeader = document.getElementById('templateActionHeader');
    if (actionHeader) {
        if (isIndividualBranch) actionHeader.classList.remove('hidden');
        else actionHeader.classList.add('hidden');
    }

    const schema = appState.templates[bId] || appState.templates['default'] || [];
    const tbody = document.getElementById('templateColumnsBody');
    tbody.innerHTML = schema.map((c, idx) => {
        const isAuto = c.key === 'sn' || !!c.readOnly;
        const reqBadge = isAuto
            ? '<span class="text-[11px] text-slate-400">स्वतः (Auto)</span>'
            : `<button type="button" onclick="toggleTemplateColRequired(${idx})" class="px-2.5 py-1 rounded-full text-xs font-bold transition ${c.required ? 'bg-red-100 text-red-700 hover:bg-red-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'}">
                    ${c.required ? 'अनिवार्य (*)' : 'ऐच्छिक'}
               </button>`;

        const actionCell = isIndividualBranch
            ? `<td class="p-3">
                    ${isAuto
                        ? '<span class="text-[11px] text-slate-400">स्थिर</span>'
                        : `<button type="button" onclick="deleteTemplateColumn(${idx})" class="bg-red-100 hover:bg-red-200 text-red-700 px-2.5 py-1 rounded text-xs font-bold flex items-center space-x-1">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                <span>हटाउनुहोस्</span>
                           </button>`}
               </td>`
            : '';

        return `
            <tr class="border-b border-slate-100">
                <td class="p-3 font-mono text-xs text-slate-500">${c.key}</td>
                <td class="p-3 font-bold">${c.label}</td>
                <td class="p-3 text-xs">${c.type}</td>
                <td class="p-3">${reqBadge}</td>
                ${actionCell}
            </tr>
        `;
    }).join('');
    lucide.createIcons();
}

async function deleteTemplateColumn(colIndex) {
    const bId = document.getElementById('templateBranchSelect').value;
    if (bId === 'default') return;

    const currentSchema = appState.templates[bId] || appState.templates['default'] || [];
    const targetCol = currentSchema[colIndex];
    if (!targetCol || targetCol.key === 'sn' || targetCol.readOnly) return;

    const editableCount = currentSchema.filter(c => c.key !== 'sn' && !c.readOnly).length;
    if (editableCount <= 1) {
        showToast('ढाँचामा कम्तिमा १ प्रविष्टि स्तम्भ रहनैपर्छ।', 'error');
        return;
    }

    if (!confirm(`के तपाईं "${targetCol.label}" स्तम्भ यस शाखाको ढाँचाबाट हटाउन चाहनुहुन्छ?`)) return;

    const newSchema = currentSchema.filter((_, idx) => idx !== colIndex);

    try {
        const response = await fetch('api/data.php?action=save_template', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ branch_id: bId, schema: newSchema })
        });
        const res = await response.json();
        if (res.success) {
            await loadAppData(true);
            showToast(`"${targetCol.label}" स्तम्भ सफलतापूर्वक हटाइयो।`);
        }
    } catch (e) {
        console.error('Error removing template column:', e);
        showToast('स्तम्भ हटाउन असफल भयो!', 'error');
    }
}

async function toggleTemplateColRequired(colIndex) {
    const bId = document.getElementById('templateBranchSelect').value;
    const currentSchema = appState.templates[bId] || appState.templates['default'] || [];
    if (!currentSchema[colIndex]) return;

    const newSchema = currentSchema.map((col, idx) =>
        idx === colIndex ? { ...col, required: !col.required } : col
    );

    try {
        const response = await fetch('api/data.php?action=save_template', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ branch_id: bId, schema: newSchema })
        });
        const res = await response.json();
        if (res.success) {
            await loadAppData(true);
            showToast(newSchema[colIndex].required ? 'स्तम्भ अनिवार्य (*) बनाइयो।' : 'स्तम्भ ऐच्छिक बनाइयो।');
        }
    } catch (e) {
        console.error('Error toggling required column:', e);
        showToast('अपडेट गर्न असफल भयो!', 'error');
    }
}

async function handleColumnAdd(event) {
    event.preventDefault();
    const bId = document.getElementById('templateBranchSelect').value;
    const label = document.getElementById('newColLabel').value;
    const type = document.getElementById('newColType').value;
    const width = document.getElementById('newColWidth').value;
    const reqCheckbox = document.getElementById('newColRequired');
    const required = reqCheckbox ? reqCheckbox.checked : false;

    const currentSchema = appState.templates[bId] || appState.templates['default'] || [];
    const key = `custom_${Date.now()}`;

    const newSchema = [...currentSchema, { key, label, type, required, width }];

    try {
        const response = await fetch('api/data.php?action=save_template', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ branch_id: bId, schema: newSchema })
        });
        const res = await response.json();
        if (res.success) {
            document.getElementById('newColLabel').value = '';
            if (reqCheckbox) reqCheckbox.checked = false;
            await loadAppData(true);
            showToast('स्तम्भ ढाँचा सफलतापूर्वक सुरक्षित गरियो!');
        }
    } catch (e) {
        console.error('Error saving template column:', e);
        showToast('स्तम्भ ढाँचा सुरक्षित गर्न असफल भयो!', 'error');
    }
}

async function handleSendAlert(event) {
    event.preventDefault();
    const title = document.getElementById('alertTitle').value;
    const targetBranchId = document.getElementById('alertTargetBranch').value;
    const priority = document.getElementById('alertPriority').value;
    const message = document.getElementById('alertMessage').value;

    try {
        const response = await fetch('api/data.php?action=save_alert', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                title, message, priority, target_branch_id: targetBranchId, sender: 'गाउँ कार्यपालिकाको कार्यालय (Admin)'
            })
        });
        const res = await response.json();
        if (res.success) {
            document.getElementById('alertTitle').value = '';
            document.getElementById('alertMessage').value = '';
            await loadAppData(true);
            showToast('सूचना सफलतापूर्वक प्रसारण गरियो।');
        }
    } catch (e) {
        console.error('Error broadcasting alert:', e);
        showToast('सूचना प्रसारण गर्न असफल भयो!', 'error');
    }
}

async function handleCreateUser(event) {
    event.preventDefault();
    const username = document.getElementById('userUsername').value.trim();
    const name = document.getElementById('userName').value.trim();
    const password = document.getElementById('userPassword').value;
    const role = document.getElementById('userRole').value;
    const branch_id = role === 'admin' ? null : document.getElementById('userBranchSelect').value;

    if (password.length < 6) {
        showToast('पासवर्ड कम्तिमा ६ अक्षरको हुनुपर्छ।', 'error');
        return;
    }

    try {
        const response = await fetch('api/data.php?action=save_user', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, password, name, role, branch_id })
        });
        const res = await response.json();
        if (res.success) {
            document.getElementById('userUsername').value = '';
            document.getElementById('userName').value = '';
            document.getElementById('userPassword').value = '';
            await loadAppData(true);
            showToast('प्रयोगकर्ता खाता सफलतापूर्वक सिर्जना गरियो।');
        } else {
            showToast(res.message || 'प्रयोगकर्ता सिर्जना गर्न असफल भयो!', 'error');
        }
    } catch (e) {
        console.error('Error creating user:', e);
        showToast('प्रयोगकर्ता सिर्जना गर्न असफल भयो!', 'error');
    }
}

function renderAlertsList() {
    const container = document.getElementById('alertHistoryList');
    container.innerHTML = appState.alerts.map(a => `
        <div class="p-3 bg-slate-50 rounded border-l-4 border-l-red-700 border border-slate-300 space-y-1">
            <div class="font-bold text-sm text-navy-800">${a.title}</div>
            <p class="text-xs text-slate-600">${a.message}</p>
            <div class="text-[10px] text-slate-400">मिति: ${a.date} | प्रेषक: ${a.sender}</div>
        </div>
    `).join('');
}

function renderUserList() {
    const tbody = document.getElementById('userTableBody');
    tbody.innerHTML = appState.users.map((u, i) => `
        <tr class="border-b border-slate-100">
            <td class="p-3">${i + 1}</td>
            <td class="p-3 font-bold text-navy-800">${u.username}</td>
            <td class="p-3 text-xs font-semibold">${u.role === 'admin' ? 'प्रशासक' : 'शाखा युजर'}</td>
            <td class="p-3 text-xs">${u.role === 'admin' ? 'पालिका' : (appState.branches.find(b => b.id == u.branch_id)?.name || '-')}</td>
        </tr>
    `).join('');

    const bSelect = document.getElementById('userBranchSelect');
    const prevVal = bSelect.value;
    bSelect.innerHTML = appState.branches.map(b => `<option value="${b.id}">${b.name}</option>`).join('');
    if (prevVal && [...bSelect.options].some(o => o.value === prevVal)) {
        bSelect.value = prevVal;
    }
}

// Client Side Word Document (.docx) Exporter
async function exportWordDocument() {
    const fyId = document.getElementById('filterFySelect').value;
    const periodId = document.getElementById('filterPeriodSelect').value;
    const fyObj = appState.fiscalYears.find(f => f.id == fyId) || appState.fiscalYears[0];
    const pObj = appState.periods.find(p => p.id == periodId) || appState.periods[0];
    const matchingSubmissions = appState.submissions.filter(s => s.fiscal_year_id == fyId && s.period_id == periodId && s.status === 'Submitted');

    if (typeof docx === 'undefined') {
        alert('Word exporter library loading... Please try again in a moment.');
        return;
    }

    const { Document, Packer, Paragraph, TextRun, Table, TableRow, TableCell, WidthType, AlignmentType } = docx;

    const children = [
        new Paragraph({ children: [new TextRun({ text: "नेपाल सरकार", bold: true, size: 20 })], alignment: AlignmentType.CENTER }),
        new Paragraph({ children: [new TextRun({ text: "सन्दकपुर गाउँपालिका / पालिका कार्यालय", bold: true, size: 28, color: "1A365D" })], alignment: AlignmentType.CENTER }),
        new Paragraph({ children: [new TextRun({ text: `एकीकृत प्रगति प्रतिवेदन (${fyObj?.title} - ${pObj?.title})`, bold: true, size: 22, color: "059669" })], alignment: AlignmentType.CENTER })
    ];

    matchingSubmissions.forEach((sub, idx) => {
        const isFree = sub.entry_mode === 'freewriting';
        const modeTitle = isFree ? ' (खुला प्रतिवेदन)' : ' (ढाँचा अनुसार)';
        const schema = appState.templates[sub.branch_id] || appState.templates['default'] || [];
        children.push(new Paragraph({ children: [new TextRun({ text: `${idx + 1}. ${sub.branch_name}${modeTitle}`, bold: true, size: 22 })], space: { before: 300, after: 100 } }));

        // Template Table (for Template Mode submissions)
        if (!isFree && sub.template_data && sub.template_data.length > 0) {
            const headerCells = schema.map(c => new TableCell({ children: [new Paragraph({ children: [new TextRun({ text: c.label, bold: true, size: 16 })] })] }));
            const rows = sub.template_data.map((r, rIdx) => {
                const cells = schema.map(c => {
                    let val = r[c.key];
                    if (c.key === 'sn') val = rIdx + 1;
                    return new TableCell({ children: [new Paragraph({ children: [new TextRun({ text: String(val !== undefined && val !== '' ? val : '-'), size: 16 })] })] });
                });
                return new TableRow({ children: cells });
            });

            children.push(new Table({ rows: [new TableRow({ children: headerCells }), ...rows], width: { size: 100, type: WidthType.PERCENTAGE } }));
        }

        // Free-Writing Narrative Text
        if (sub.free_writing_text && sub.free_writing_text.trim()) {
            children.push(new Paragraph({ children: [new TextRun({ text: 'खुला / गुणात्मक प्रतिवेदन विवरण:', bold: true, size: 18 })], space: { before: 150, after: 60 } }));
            sub.free_writing_text.split(/\r?\n/).forEach(line => {
                children.push(new Paragraph({ children: [new TextRun({ text: line, size: 18 })], space: { after: 40 } }));
            });
        }

        // User-Created Custom Tables (from Free-Writing Mode)
        if (sub.custom_tables && sub.custom_tables.length > 0) {
            sub.custom_tables.forEach((tbl, tIdx) => {
                const titleText = tbl.title || `तालिका ${tIdx + 1}`;
                children.push(new Paragraph({ children: [new TextRun({ text: titleText, bold: true, size: 18 })], space: { before: 180, after: 80 } }));

                const headers = tbl.headers || [];
                if (headers.length > 0) {
                    const headerCells = headers.map(h => new TableCell({ children: [new Paragraph({ children: [new TextRun({ text: String(h || '-'), bold: true, size: 16 })] })] }));
                    const rows = (tbl.rows || []).map(r => {
                        const cells = headers.map((_, cIdx) => {
                            const val = r[cIdx];
                            return new TableCell({ children: [new Paragraph({ children: [new TextRun({ text: String(val !== undefined && String(val).trim() !== '' ? val : '-'), size: 16 })] })] });
                        });
                        return new TableRow({ children: cells });
                    });
                    children.push(new Table({ rows: [new TableRow({ children: headerCells }), ...rows], width: { size: 100, type: WidthType.PERCENTAGE } }));
                }
            });
        }
    });

    const doc = new Document({ sections: [{ children: children }] });
    const blob = await Packer.toBlob(doc);
    saveAs(blob, `Progress_Report_${fyObj?.title.replace('/', '-')}.docx`);
}
