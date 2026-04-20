export async function fetchDashboard(filters = {}) {
    const params = new URLSearchParams(
        Object.fromEntries(Object.entries(filters).filter(([, v]) => v))
    );
    const res = await fetch(`/api/revenue/dashboard?${params}`);
    if (!res.ok) throw new Error(`Dashboard fetch failed: ${res.status}`);
    return res.json();
}

export async function fetchReconciliation(filters = {}) {
    const params = new URLSearchParams(
        Object.fromEntries(Object.entries(filters).filter(([, v]) => v))
    );
    const res = await fetch(`/api/revenue/reconcile?${params}`);
    if (!res.ok) throw new Error(`Reconciliation fetch failed: ${res.status}`);
    return res.json();
}
