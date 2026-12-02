const API = 'backend/api.php';
const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
let appData = { faculty: [], rooms: [], subjects: [], schedule: [], latest: null };
let toastTimer;

const $ = (selector) => document.querySelector(selector);
const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));

function showToast(message, isError = false) {
  const toast = $('#toast');
  toast.textContent = message;
  toast.className = `toast show${isError ? ' error' : ''}`;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { toast.className = 'toast'; }, 3200);
}

async function api(action, payload = null) {
  const options = payload === null ? { method: 'GET' } : {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
  };
  const response = await fetch(`${API}?action=${encodeURIComponent(action)}`, options);
  let result;
  try { result = await response.json(); }
  catch { throw new Error(`Server returned an invalid response (HTTP ${response.status}). Check PHP and MySQL.`); }
  if (!response.ok || !result.success) throw new Error(result.message || `Request failed (HTTP ${response.status}).`);
  return result;
}

function navigate(view) {
  document.querySelectorAll('.view').forEach(el => el.classList.toggle('active', el.id === `view-${view}`));
  document.querySelectorAll('.nav-link').forEach(el => el.classList.toggle('active', el.dataset.view === view));
  const titles = { dashboard: 'Dashboard', data: 'Manage Data', timetable: 'Timetable', evaluation: 'Evaluation & Reports' };
  $('#pageTitle').textContent = titles[view] || 'Dashboard';
  if (view === 'evaluation') loadEvaluation().catch(err => showToast(err.message, true));
}

function renderDashboard(data) {
  $('#statSubjects').textContent = data.subjects;
  $('#statFaculty').textContent = data.faculty;
  $('#statRooms').textContent = data.rooms;
  $('#statEntries').textContent = data.timetable_entries;
}

function renderData() {
  $('#facultyRows').innerHTML = appData.faculty.length ? appData.faculty.map(f => `<tr><td>${escapeHtml(f.name)}</td><td>${escapeHtml(f.department)}</td></tr>`).join('') : '<tr><td class="empty-row" colspan="2">No faculty added yet.</td></tr>';
  $('#roomRows').innerHTML = appData.rooms.length ? appData.rooms.map(r => `<tr><td>${escapeHtml(r.name)}</td><td>${escapeHtml(r.capacity)}</td></tr>`).join('') : '<tr><td class="empty-row" colspan="2">No classrooms added yet.</td></tr>';
  $('#subjectRows').innerHTML = appData.subjects.length ? appData.subjects.map(s => `<tr><td>${escapeHtml(s.code)}</td><td>${escapeHtml(s.name)}</td><td>${escapeHtml(s.faculty_name)}</td><td>${escapeHtml(s.batch)}</td><td>${escapeHtml(s.sessions_per_week)}</td></tr>`).join('') : '<tr><td class="empty-row" colspan="5">No subjects added yet.</td></tr>';
  const selected = $('#subjectFaculty').value;
  $('#subjectFaculty').innerHTML = '<option value="">Select faculty</option>' + appData.faculty.map(f => `<option value="${f.id}">${escapeHtml(f.name)} – ${escapeHtml(f.department)}</option>`).join('');
  if (selected && appData.faculty.some(f => String(f.id) === selected)) $('#subjectFaculty').value = selected;
}

function renderTimetable(schedule) {
  const head = '<tr><th>Day / Period</th>' + [1,2,3,4,5,6].map(p => `<th>Period ${p}</th>`).join('') + '</tr>';
  $('#timetableHead').innerHTML = head;
  if (!schedule.length) {
    $('#timetableBody').innerHTML = '<tr><td class="empty-cell" colspan="7">No timetable generated yet. Add data and run the Genetic Algorithm.</td></tr>';
    return;
  }
  const cells = {};
  schedule.forEach(item => {
    const key = `${item.day}|${item.period}`;
    if (!cells[key]) cells[key] = [];
    cells[key].push(item);
  });
  $('#timetableBody').innerHTML = days.map(day => {
    const cols = [1,2,3,4,5,6].map(period => {
      const entries = cells[`${day}|${period}`] || [];
      return `<td>${entries.map(item => `<div class="class-chip"><strong>${escapeHtml(item.code)} · ${escapeHtml(item.subject)}</strong><span>${escapeHtml(item.faculty)}</span><span>${escapeHtml(item.batch)} · ${escapeHtml(item.room)}</span></div>`).join('')}</td>`;
    }).join('');
    return `<tr><td>${day}</td>${cols}</tr>`;
  }).join('');
}

async function refreshAll() {
  const [listResult, dashResult] = await Promise.all([api('list'), api('dashboard')]);
  appData = listResult.data;
  renderData();
  renderTimetable(appData.schedule);
  renderDashboard(dashResult.data);
  if (appData.schedule.length) $('#scheduleNotice').textContent = `Current timetable: ${appData.schedule.length} weekly sessions. Run Simulated Annealing to attempt further conflict reduction.`;
}

async function runAlgorithm(action) {
  const button = action === 'generate' ? $('#generateBtn') : $('#optimizeBtn');
  const original = button.textContent;
  button.disabled = true;
  button.textContent = action === 'generate' ? 'Generating…' : 'Optimizing…';
  try {
    const result = await api(action);
    appData.schedule = result.schedule;
    renderTimetable(appData.schedule);
    $('#scheduleNotice').textContent = `${result.message} ${result.summary.count} sessions · ${result.summary.conflicts.total} conflicts · ${result.summary.quality}% quality.`;
    showToast(result.message + ` Quality: ${result.summary.quality}%.`);
    await refreshAll();
    navigate('timetable');
  } catch (error) {
    showToast(error.message, true);
  } finally {
    button.disabled = false;
    button.textContent = original;
  }
}

async function loadEvaluation() {
  const result = await api('evaluation');
  const d = result.data;
  $('#qualityScore').textContent = `${d.quality}%`;
  $('#scoreRing').style.background = `conic-gradient(var(--purple-600) ${d.quality * 3.6}deg, #eee8f4 0deg)`;
  $('#conflictCount').textContent = d.conflicts.total;
  $('#facultyConflicts').textContent = d.conflicts.faculty;
  $('#batchConflicts').textContent = d.conflicts.batch;
  $('#roomConflicts').textContent = d.conflicts.room;
  $('#scheduledCount').textContent = d.count;
  $('#algorithmName').textContent = d.latest ? d.latest.algorithm : 'Not run';
  $('#lastRun').textContent = d.latest ? new Date(d.latest.created_at.replace(' ', 'T')).toLocaleString() : '—';
  $('#scoreMessage').textContent = d.count ? (d.conflicts.total === 0 ? 'No overlapping faculty, batch or room assignments detected.' : 'Some overlapping assignments remain. Try optimization or review your input data.') : 'Generate a timetable to calculate its quality.';
  $('#reportText').innerHTML = d.count
    ? `<p><strong>Algorithm used:</strong> ${escapeHtml(d.latest?.algorithm || 'Not recorded')}</p><p><strong>Total scheduled sessions:</strong> ${d.count}</p><p><strong>Quality score:</strong> ${d.quality}%</p><p><strong>Conflict summary:</strong> ${d.conflicts.faculty} faculty, ${d.conflicts.batch} batch and ${d.conflicts.room} room overlaps.</p><p><strong>Interpretation:</strong> A conflict occurs when two classes use the same faculty member, batch or classroom at the same day and period. The prototype checks these hard constraints.</p>`
    : 'No evaluation available. Generate a timetable first.';
}

async function submitForm(form, action) {
  const payload = Object.fromEntries(new FormData(form).entries());
  try {
    await api(action, payload);
    form.reset();
    if (form.id === 'roomForm') form.elements.capacity.value = 60;
    if (form.id === 'subjectForm') { form.elements.sessions_per_week.value = 3; form.elements.students.value = 60; }
    await refreshAll();
    showToast('Information saved successfully.');
  } catch (error) { showToast(error.message, true); }
}

document.querySelectorAll('.nav-link').forEach(button => button.addEventListener('click', () => navigate(button.dataset.view)));
document.querySelectorAll('[data-go]').forEach(button => button.addEventListener('click', () => navigate(button.dataset.go)));
$('#facultyForm').addEventListener('submit', event => { event.preventDefault(); submitForm(event.currentTarget, 'add_faculty'); });
$('#roomForm').addEventListener('submit', event => { event.preventDefault(); submitForm(event.currentTarget, 'add_room'); });
$('#subjectForm').addEventListener('submit', event => { event.preventDefault(); submitForm(event.currentTarget, 'add_subject'); });
$('#generateBtn').addEventListener('click', () => runAlgorithm('generate'));
$('#optimizeBtn').addEventListener('click', () => runAlgorithm('optimize'));
$('#quickGenerate').addEventListener('click', () => { navigate('timetable'); runAlgorithm('generate'); });
$('#quickOptimize').addEventListener('click', () => { navigate('timetable'); runAlgorithm('optimize'); });
$('#refreshEvaluation').addEventListener('click', () => loadEvaluation().then(() => showToast('Evaluation refreshed.')).catch(err => showToast(err.message, true)));
$('#printReport').addEventListener('click', () => window.print());

refreshAll().catch(error => showToast(error.message, true));
