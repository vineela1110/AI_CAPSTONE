<?php
// AI Capstone - main website page
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AI Capstone | Smart Timetable Scheduler</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar">
      <div class="brand"><div class="brand-mark">AI</div><div><strong>AI Capstone</strong><small>Smart Scheduler</small></div></div>
      <div class="nav-label">WORKSPACE</div>
      <button class="nav-link active" data-view="dashboard"><span>▦</span> Dashboard</button>
      <button class="nav-link" data-view="data"><span>▤</span> Manage Data</button>
      <button class="nav-link" data-view="timetable"><span>▦</span> Timetable</button>
      <button class="nav-link" data-view="evaluation"><span>◉</span> Evaluation & Reports</button>
      <div class="sidebar-note"><strong>Optimization Engine</strong><p>Genetic Algorithm + Simulated Annealing</p><span class="status-dot"></span> System ready</div>
      <div class="sidebar-footer">B.Tech CSE · AI Capstone</div>
    </aside>

    <main class="main-content">
      <header class="topbar"><div><div class="eyebrow">UNIVERSITY RESOURCE PLANNER</div><h1 id="pageTitle">Dashboard</h1></div><div class="topbar-right"><span class="live-pill"><i></i> Local system</span><div class="avatar">A</div></div></header>

      <section class="view active" id="view-dashboard">
        <div class="welcome-panel"><div><p class="eyebrow light">INTELLIGENT ACADEMIC PLANNING</p><h2>Build better timetables.<br><em>Optimize every slot.</em></h2><p>Generate feasible university schedules and improve them using AI-inspired optimization algorithms.</p><button class="button button-white" id="quickGenerate">Generate timetable <span>→</span></button></div><div class="welcome-orbit"><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="orbit-core">AI</div><span class="orbit-tag tag-ga">GENETIC<br>ALGORITHM</span><span class="orbit-tag tag-sa">SIMULATED<br>ANNEALING</span></div></div>
        <div class="stats-grid">
          <article class="stat-card"><div class="stat-icon lavender">▤</div><span>Total subjects</span><strong id="statSubjects">0</strong><small>Academic courses</small></article>
          <article class="stat-card"><div class="stat-icon pink">♙</div><span>Faculty members</span><strong id="statFaculty">0</strong><small>Teaching resources</small></article>
          <article class="stat-card"><div class="stat-icon blue">⌂</div><span>Classrooms</span><strong id="statRooms">0</strong><small>Available rooms</small></article>
          <article class="stat-card"><div class="stat-icon green">▦</div><span>Scheduled classes</span><strong id="statEntries">0</strong><small>Weekly timetable slots</small></article>
        </div>
        <div class="section-heading"><div><p class="eyebrow">PROJECT MODULES</p><h2>Scheduling workflow</h2></div></div>
        <div class="module-grid">
          <article class="module-card"><div class="module-number">01</div><div class="module-symbol">✧</div><h3>AI-Based Timetable Generation</h3><p>Use a Genetic Algorithm to create a candidate timetable from subjects, faculty, rooms and weekly periods.</p><button class="text-button" data-go="data">Manage input data →</button></article>
          <article class="module-card"><div class="module-number">02</div><div class="module-symbol">⟳</div><h3>Optimization & Conflict Resolution</h3><p>Apply Simulated Annealing to explore alternative time slots and reduce faculty, batch and room clashes.</p><button class="text-button" id="quickOptimize">Optimize schedule →</button></article>
          <article class="module-card"><div class="module-number">03</div><div class="module-symbol">▥</div><h3>Evaluation & Visualization</h3><p>Review the weekly schedule, conflict count and schedule quality in a clear dashboard.</p><button class="text-button" data-go="evaluation">View evaluation →</button></article>
        </div>
      </section>

      <section class="view" id="view-data">
        <div class="section-heading"><div><p class="eyebrow">INPUT MANAGEMENT</p><h2>Manage university data</h2><p class="muted">Add faculty, classrooms and subjects before generating the timetable.</p></div></div>
        <div class="data-grid">
          <article class="panel"><div class="panel-heading"><div><span class="panel-kicker">RESOURCE 01</span><h3>Add faculty</h3></div><span class="panel-icon">♙</span></div><form id="facultyForm" class="stack-form"><label>Faculty name<input name="name" required maxlength="100" placeholder="e.g. Dr. Anitha"></label><label>Department<input name="department" required maxlength="100" placeholder="e.g. Computer Science"></label><button class="button button-primary" type="submit">Add faculty</button></form><div class="table-wrap"><table><thead><tr><th>Name</th><th>Department</th></tr></thead><tbody id="facultyRows"></tbody></table></div></article>
          <article class="panel"><div class="panel-heading"><div><span class="panel-kicker">RESOURCE 02</span><h3>Add classroom</h3></div><span class="panel-icon">⌂</span></div><form id="roomForm" class="stack-form"><label>Room name<input name="name" required maxlength="50" placeholder="e.g. Lab 101"></label><label>Room capacity<input name="capacity" type="number" min="1" max="500" required value="60"></label><button class="button button-primary" type="submit">Add classroom</button></form><div class="table-wrap"><table><thead><tr><th>Room</th><th>Capacity</th></tr></thead><tbody id="roomRows"></tbody></table></div></article>
          <article class="panel panel-wide"><div class="panel-heading"><div><span class="panel-kicker">ACADEMIC DATA</span><h3>Add subject</h3></div><span class="panel-icon">▤</span></div><form id="subjectForm" class="form-grid"><label>Subject name<input name="name" required maxlength="120" placeholder="e.g. Database Management Systems"></label><label>Subject code<input name="code" required maxlength="20" placeholder="e.g. CS301"></label><label>Faculty<select name="faculty_id" id="subjectFaculty" required><option value="">Select faculty</option></select></label><label>Batch / Class<input name="batch" required maxlength="50" placeholder="e.g. CSE-III-A"></label><label>Sessions per week<input name="sessions_per_week" type="number" min="1" max="15" required value="3"></label><label>Students<input name="students" type="number" min="1" max="500" required value="60"></label><div class="form-action"><button class="button button-primary" type="submit">Add subject</button></div></form><div class="table-wrap"><table><thead><tr><th>Code</th><th>Subject</th><th>Faculty</th><th>Batch</th><th>Sessions / week</th></tr></thead><tbody id="subjectRows"></tbody></table></div></article>
        </div>
      </section>

      <section class="view" id="view-timetable">
        <div class="section-heading section-heading-wrap"><div><p class="eyebrow">MODULE 01 & 02</p><h2>Weekly timetable</h2><p class="muted">Generate a schedule, then optimize it to reduce clashes.</p></div><div class="action-row"><button class="button button-secondary" id="generateBtn">✧ Generate with GA</button><button class="button button-primary" id="optimizeBtn">⟳ Optimize with SA</button></div></div>
        <div class="notice" id="scheduleNotice">Add faculty, rooms and subjects, then select Generate with GA.</div>
        <div class="timetable-panel"><div class="table-wrap"><table class="schedule-table"><thead id="timetableHead"></thead><tbody id="timetableBody"><tr><td class="empty-cell" colspan="6">No timetable generated yet.</td></tr></tbody></table></div></div>
      </section>

      <section class="view" id="view-evaluation">
        <div class="section-heading"><div><p class="eyebrow">MODULE 03</p><h2>Evaluation & reports</h2><p class="muted">Measure timetable quality and review scheduling conflicts.</p></div><button class="button button-secondary" id="refreshEvaluation">Refresh evaluation</button></div>
        <div class="evaluation-grid"><article class="panel score-panel"><span class="panel-kicker">SCHEDULE QUALITY</span><div class="score-ring" id="scoreRing"><div><strong id="qualityScore">0%</strong><small>Quality score</small></div></div><p class="muted" id="scoreMessage">Generate a timetable to calculate its quality.</p></article><article class="panel"><span class="panel-kicker">CONFLICT ANALYSIS</span><h3 class="large-metric" id="conflictCount">0</h3><p class="muted">Detected overlapping assignments</p><div class="metric-line"><span>Faculty conflicts</span><strong id="facultyConflicts">0</strong></div><div class="metric-line"><span>Batch conflicts</span><strong id="batchConflicts">0</strong></div><div class="metric-line"><span>Room conflicts</span><strong id="roomConflicts">0</strong></div></article><article class="panel"><span class="panel-kicker">OPTIMIZATION SUMMARY</span><h3 class="large-metric" id="scheduledCount">0</h3><p class="muted">Scheduled weekly sessions</p><div class="metric-line"><span>Algorithm</span><strong id="algorithmName">Not run</strong></div><div class="metric-line"><span>Last run</span><strong id="lastRun">—</strong></div></article></div>
        <article class="panel report-panel"><div class="panel-heading"><div><span class="panel-kicker">DETAILED REPORT</span><h3>Schedule assessment</h3></div><button class="button button-outline" id="printReport">Print report</button></div><div id="reportText" class="report-text">No evaluation available. Generate a timetable first.</div></article>
      </section>
      <footer class="page-footer">AI Capstone · University Timetable Scheduling & Optimization · Local demonstration</footer>
    </main>
  </div>
  <div class="toast" id="toast" role="status"></div>
  <script src="assets/js/app.js"></script>
</body>
</html>
