const API_BASE = new URLSearchParams(location.search).get('api') || 'http://localhost:5080';
const TAKE = 50; // summary cards cover the same window as the table; keep in step with "(up to 50)" in index.html
const byId = (id) => document.getElementById(id);
const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));

async function loadSessions() {
  byId('status').textContent = 'Refreshing…';
  try {
    const response = await fetch(`${API_BASE}/api/sessions?take=${TAKE}`);
    if (!response.ok) throw new Error(`API returned ${response.status}`);
    const sessions = await response.json();
    byId('total').textContent = sessions.length;
    byId('completion').textContent = sessions.length
      ? `${Math.round(100 * sessions.filter((s) => s.completed).length / sessions.length)}%` : '—';
    byId('score').textContent = sessions.length
      ? `${Math.round(sessions.reduce((sum, s) => sum + s.score, 0) / sessions.length)} / 100` : '—';
    byId('sessions').innerHTML = sessions.length ? sessions.map((s) => `<tr>
      <td>${escapeHtml(s.scenarioName)}</td><td>${escapeHtml(s.vesselName)}</td>
      <td>${Number(s.durationSeconds).toFixed(0)} sec</td><td>${Number(s.maxSpeedKnots).toFixed(1)} kn</td>
      <td><span class="badge ${s.completed ? '' : 'incomplete'}">${s.completed ? 'Completed' : 'Incomplete'}</span></td>
      <td>${s.score}</td><td>${new Date(s.createdUtc).toLocaleString()}</td></tr>`).join('')
      : '<tr><td colspan="7">No saved sessions yet. Complete an exercise in Unity and press Enter.</td></tr>';
    byId('status').textContent = 'Connected';
  } catch (error) {
    byId('status').textContent = 'API unavailable';
    byId('sessions').innerHTML = `<tr><td colspan="7">${escapeHtml(error.message)}. Start the API and SQL Server, then refresh.</td></tr>`;
  }
}
byId('refresh').addEventListener('click', loadSessions);
loadSessions();
