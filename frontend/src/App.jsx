import { useCallback, useEffect, useState } from 'react';
import { apiRequest, authApi, getToken, setToken } from './api/client';
import './App.css';

const TABS = ['tasks', 'activity', 'projects', 'notifications'];

function toLaravelDateTime(value) {
  if (!value) return undefined;
  // datetime-local gives "YYYY-MM-DDTHH:mm" -> "YYYY-MM-DD HH:mm:00"
  const normalized = value.replace('T', ' ');
  return normalized.length === 16 ? `${normalized}:00` : normalized;
}

function normalizeList(payload, keys = []) {
  if (Array.isArray(payload)) return payload;
  for (const key of keys) {
    const candidate = payload?.[key];
    if (Array.isArray(candidate)) return candidate;
  }
  if (Array.isArray(payload?.data?.data)) return payload.data.data;
  if (Array.isArray(payload?.data)) return payload.data;
  return [];
}

export default function App() {
  const [user, setUser] = useState(null);
  const [checkingSession, setCheckingSession] = useState(Boolean(getToken()));
  const [activeTab, setActiveTab] = useState('tasks');

  // Login form state
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [authError, setAuthError] = useState('');
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    const token = getToken();
    if (!token) {
      setCheckingSession(false);
      return;
    }

    authApi
      .me()
      .then((data) => {
        setUser(data.user ?? data);
      })
      .catch(() => {
        setToken(null);
        setUser(null);
      })
      .finally(() => {
        setCheckingSession(false);
      });
  }, []);

  async function handleLogin(e) {
    e.preventDefault();
    setAuthError('');
    setSubmitting(true);

    try {
      const data = await authApi.login(email, password);
      const token = data.token ?? data.access_token ?? data.data?.token;
      if (!token) {
        throw new Error('Login succeeded but no token was returned by /auth/login.');
      }
      setToken(token);

      const meData = data.user ? { user: data.user } : await authApi.me();
      setUser(meData.user ?? meData);
      setPassword('');
    } catch (err) {
      setToken(null);
      setAuthError(err.message || 'Unable to sign in.');
    } finally {
      setSubmitting(false);
    }
  }

  async function handleLogout() {
    try {
      await authApi.logout();
    } catch {
      // Clear local session even if server token is already invalid
    } finally {
      setToken(null);
      setUser(null);
      setActiveTab('tasks');
    }
  }

  if (checkingSession) {
    return (
      <main className="uniteam-shell">
        <p>Checking session...</p>
      </main>
    );
  }

  if (!user) {
    return (
      <main className="uniteam-shell">
        <section className="uniteam-card">
          <h1>UniTeam</h1>
          <p>Sign in with your university account to continue.</p>

          <form onSubmit={handleLogin} className="uniteam-form">
            <label>
              Email
              <input
                type="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="student01@unikl.edu.my"
              />
            </label>

            <label>
              Password
              <input
                type="password"
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="Enter your password"
              />
            </label>

            {authError && (
              <p role="alert" className="uniteam-error">
                {authError}
              </p>
            )}

            <button type="submit" disabled={submitting}>
              {submitting ? 'Signing in...' : 'Sign in'}
            </button>
          </form>
        </section>
      </main>
    );
  }

  const isLecturer = user.role === 'lecturer';

  return (
    <main className="uniteam-shell">
      <header className="uniteam-topbar">
        <div>
          <strong>UniTeam</strong>
          <span>
            {' '}
            — {user.name} ({user.role || 'member'})
          </span>
        </div>
        <button type="button" onClick={handleLogout}>
          Logout
        </button>
      </header>

      <nav className="uniteam-tabs" aria-label="Workspace sections">
        {TABS.map((tab) => (
          <button
            key={tab}
            type="button"
            aria-pressed={activeTab === tab}
            onClick={() => setActiveTab(tab)}
          >
            {tab === 'activity'
              ? 'Activity Logs'
              : tab[0].toUpperCase() + tab.slice(1)}
          </button>
        ))}
      </nav>

      <section className="uniteam-panel">
        {activeTab === 'tasks' && (
          <TasksPanel user={user} isLecturer={isLecturer} />
        )}
        {activeTab === 'activity' && <ActivityLogsPanel />}
        {activeTab === 'projects' && (
          <ProjectsPanel user={user} isLecturer={isLecturer} />
        )}
        {activeTab === 'notifications' && <NotificationsPanel />}
      </section>
    </main>
  );
}

function TasksPanel({ user, isLecturer }) {
  const [tasks, setTasks] = useState([]);
  const [loadingTasks, setLoadingTasks] = useState(true);
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [dueAt, setDueAt] = useState('');
  const [projectId, setProjectId] = useState('2');
  const [assigneeId, setAssigneeId] = useState(String(user?.id ?? ''));
  const [statusMessage, setStatusMessage] = useState('');
  const [error, setError] = useState('');
  const [fieldErrors, setFieldErrors] = useState([]);
  const [busy, setBusy] = useState(false);

  const loadTasks = useCallback(async () => {
    setLoadingTasks(true);
    try {
      const data = await apiRequest('/tasks');
      setTasks(normalizeList(data, ['tasks', 'items']));
    } catch (err) {
      if (err?.status !== 404 && err?.status !== 405) {
        setError((prev) => prev || err?.message || 'Failed to load tasks.');
      }
    } finally {
      setLoadingTasks(false);
    }
  }, []);

  useEffect(() => {
    loadTasks();
  }, [loadTasks]);

  async function handleCreateTask(e) {
    e.preventDefault();
    setError('');
    setFieldErrors([]);
    setStatusMessage('');
    setBusy(true);

    try {
      const formattedDueAt = toLaravelDateTime(dueAt);
      const assigneeNum = assigneeId ? Number(assigneeId) : undefined;
      const payload = {
        title,
        description: description || undefined,
        due_at: formattedDueAt,
        deadline: formattedDueAt,
        project_id: projectId ? Number(projectId) : undefined,
        assignee_ids: assigneeNum ? [assigneeNum] : [],
        assignee_id: assigneeNum,
        assigned_to: assigneeNum,
      };

      const res = await apiRequest('/tasks', {
        method: 'POST',
        body: JSON.stringify(payload),
      });

      const created = res.task ?? res.data ?? res;
      setTasks((prev) => [created, ...prev.filter((t) => t.id !== created?.id)]);
      setTitle('');
      setDescription('');
      setDueAt('');
      setStatusMessage('Task created.');
      await loadTasks();
    } catch (err) {
      setError(err.message || 'Failed to create task.');
      if (err.data?.errors && typeof err.data.errors === 'object') {
        const flat = Object.entries(err.data.errors).flatMap(([field, msgs]) =>
          (Array.isArray(msgs) ? msgs : [String(msgs)]).map((m) => `${field}: ${m}`)
        );
        setFieldErrors(flat);
      }
    } finally {
      setBusy(false);
    }
  }

  async function handleAcknowledge(taskId) {
    setError('');
    setStatusMessage('');
    try {
      const res = await apiRequest(`/tasks/${taskId}/acknowledge`, {
        method: 'POST',
      });
      const updated = res.task ?? res.data ?? res;
      setTasks((prev) =>
        prev.map((t) =>
          t.id === taskId
            ? {
                ...t,
                ...updated,
                acknowledged_at: updated?.acknowledged_at ?? new Date().toISOString(),
              }
            : t
        )
      );
      setStatusMessage(`Task #${taskId} acknowledged.`);
      await loadTasks();
    } catch (err) {
      setError(err.message || 'Failed to acknowledge task.');
    }
  }

  async function handleStatusChange(taskId, nextStatus) {
    setError('');
    setStatusMessage('');
    try {
      const res = await apiRequest(`/tasks/${taskId}/status`, {
        method: 'PATCH',
        body: JSON.stringify({ status: nextStatus }),
      });
      const updated = res.task ?? res.data ?? res;
      setTasks((prev) =>
        prev.map((t) =>
          t.id === taskId
            ? { ...t, ...updated, status: updated?.status ?? nextStatus }
            : t
        )
      );
      setStatusMessage(`Task #${taskId} status updated to ${nextStatus}.`);
      await loadTasks();
    } catch (err) {
      setError(err.message || 'Failed to update task status.');
    }
  }

  const safeTasks = Array.isArray(tasks) ? tasks : [];

  return (
    <div>
      <div className="uniteam-row">
        <h2>Tasks</h2>
        <button type="button" onClick={loadTasks} disabled={loadingTasks}>
          {loadingTasks ? 'Refreshing...' : 'Refresh'}
        </button>
      </div>

      {!isLecturer ? (
        <form onSubmit={handleCreateTask} className="uniteam-form">
          <label>
            Task Title
            <input
              type="text"
              required
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              placeholder="Draft SRS"
            />
          </label>

          <label>
            Description
            <input
              type="text"
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              placeholder="Optional notes"
            />
          </label>

          <label>
            Due At (must be future date/time)
            <input
              type="datetime-local"
              required
              value={dueAt}
              onChange={(e) => setDueAt(e.target.value)}
            />
          </label>

          <label>
            Project ID
            <input
              type="number"
              value={projectId}
              onChange={(e) => setProjectId(e.target.value)}
              placeholder="2"
            />
          </label>

          <label>
            Assignee User ID
            <input
              type="number"
              value={assigneeId}
              onChange={(e) => setAssigneeId(e.target.value)}
              placeholder={String(user?.id ?? 2)}
            />
          </label>

          <button type="submit" disabled={busy}>
            {busy ? 'Creating...' : 'Create Task'}
          </button>
        </form>
      ) : (
        <p>Read-only view for lecturers.</p>
      )}

      {statusMessage && <p className="uniteam-status">{statusMessage}</p>}
      {error && (
        <p role="alert" className="uniteam-error">
          {error}
        </p>
      )}
      {fieldErrors.length > 0 && (
        <ul className="uniteam-error">
          {fieldErrors.map((msg, i) => (
            <li key={i}>{msg}</li>
          ))}
        </ul>
      )}

      {loadingTasks && safeTasks.length === 0 ? (
        <p>Loading tasks...</p>
      ) : safeTasks.length === 0 ? (
        <p>
          No tasks returned yet. Create one above to test deadline validation, acknowledge,
          and status updates.
        </p>
      ) : (
        <ul className="uniteam-list">
          {safeTasks.map((task, idx) => (
            <li key={task?.id ?? task?.title ?? idx} className="uniteam-list-item">
              <div>
                <strong>
                  #{task?.id ?? '?'} — {task?.title}
                </strong>
                <div>
                  Status: <code>{task?.status || 'pending'}</code>
                  {(task?.due_at || task?.deadline) && (
                    <> · Due: {task?.due_at || task?.deadline}</>
                  )}
                  {task?.acknowledged_at && <> · Acknowledged</>}
                </div>
              </div>

              {!isLecturer && task?.id && (
                <div className="uniteam-actions">
                  <button type="button" onClick={() => handleAcknowledge(task.id)}>
                    Acknowledge
                  </button>
                  <select
                    value={task?.status || 'pending'}
                    onChange={(e) => handleStatusChange(task.id, e.target.value)}
                  >
                    <option value="pending">pending</option>
                    <option value="in_progress">in_progress</option>
                    <option value="completed">completed</option>
                  </select>
                </div>
              )}
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

function ActivityLogsPanel() {
  const [logs, setLogs] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  async function loadLogs() {
    setError('');
    setLoading(true);
    try {
      const data = await apiRequest('/activity-logs');
      setLogs(normalizeList(data, ['logs', 'items']));
    } catch (err) {
      setLogs([]);
      setError(err?.message || 'Failed to load activity logs.');
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadLogs();
  }, []);

  const safeLogs = Array.isArray(logs) ? logs : [];

  return (
    <div>
      <div className="uniteam-row">
        <h2>Activity Logs (Read-Only)</h2>
        <button type="button" onClick={loadLogs} disabled={loading}>
          {loading ? 'Refreshing...' : 'Refresh'}
        </button>
      </div>

      {error && (
        <p role="alert" className="uniteam-error">
          {error}
        </p>
      )}

      {!loading && safeLogs.length === 0 ? (
        <p>No activity logs returned yet.</p>
      ) : (
        <ul className="uniteam-list">
          {safeLogs.map((log, idx) => (
            <li key={log?.id ?? idx} className="uniteam-list-item">
              <div>
                <strong>
                  {log?.action_type || log?.action || log?.event || log?.type || 'Activity'}
                </strong>
                <div>
                  {log?.description || log?.message || JSON.stringify(log)}
                </div>
              </div>
              <small>{log?.created_at || log?.timestamp || ''}</small>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

function ProjectsPanel({ isLecturer }) {
  const [projects, setProjects] = useState([]);
  const [loading, setLoading] = useState(true);
  const [title, setTitle] = useState('');
  const [courseCode, setCourseCode] = useState('ISB38104');
  const [description, setDescription] = useState('');
  const [statusMessage, setStatusMessage] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  const loadProjects = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const data = await apiRequest('/projects');
      setProjects(normalizeList(data, ['projects', 'items']));
    } catch (err) {
      if (err?.status !== 404 && err?.status !== 405) {
        setError(err?.message || 'Failed to load projects.');
      }
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadProjects();
  }, [loadProjects]);

  async function handleCreateProject(e) {
    e.preventDefault();
    setError('');
    setStatusMessage('');
    setBusy(true);

    try {
      const payload = {
        title,
        name: title,
        course_code: courseCode || undefined,
        description: description || undefined,
      };
      const res = await apiRequest('/projects', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      const created = res.project ?? res.data ?? res;
      setProjects((prev) => [created, ...prev.filter((p) => p.id !== created?.id)]);
      setTitle('');
      setDescription('');
      setStatusMessage('Project created.');
      await loadProjects();
    } catch (err) {
      setError(err?.message || 'Failed to create project.');
    } finally {
      setBusy(false);
    }
  }

  const safeProjects = Array.isArray(projects) ? projects : [];

  return (
    <div>
      <div className="uniteam-row">
        <h2>Projects</h2>
        <button type="button" onClick={loadProjects} disabled={loading}>
          {loading ? 'Refreshing...' : 'Refresh'}
        </button>
      </div>

      <form onSubmit={handleCreateProject} className="uniteam-form">
        <label>
          Project Title
          <input
            type="text"
            required
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            placeholder="UniTeam Group 90"
          />
        </label>

        <label>
          Course Code
          <input
            type="text"
            value={courseCode}
            onChange={(e) => setCourseCode(e.target.value)}
            placeholder="ISB38104"
          />
        </label>

        <label>
          Description
          <input
            type="text"
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            placeholder="Optional summary"
          />
        </label>

        <button type="submit" disabled={busy}>
          {busy ? 'Creating...' : isLecturer ? 'Create Lecturer Project' : 'Create Group Project'}
        </button>
      </form>

      {statusMessage && <p className="uniteam-status">{statusMessage}</p>}
      {error && (
        <p role="alert" className="uniteam-error">
          {error}
        </p>
      )}

      {loading && safeProjects.length === 0 ? (
        <p>Loading projects...</p>
      ) : safeProjects.length === 0 ? (
        <p>No projects returned yet.</p>
      ) : (
        <ul className="uniteam-list">
          {safeProjects.map((project, idx) => (
            <li key={project?.id ?? idx} className="uniteam-list-item">
              <div>
                <strong>
                  #{project?.id ?? '?'} — {project?.title || project?.name || 'Untitled'}
                </strong>
                <div>
                  {project?.course_code && <>Course: <code>{project.course_code}</code> · </>}
                  {project?.description || 'No description'}
                </div>
              </div>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

function NotificationsPlaceholder() {
  return <p>Notifications wiring comes next (GET /notifications, mark read).</p>;
}

function NotificationsPanel() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [statusMessage, setStatusMessage] = useState('');

  const loadNotifications = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const data = await apiRequest('/notifications');
      setItems(normalizeList(data, ['notifications', 'items']));
    } catch (err) {
      if (err?.status !== 404 && err?.status !== 405) {
        setError(err?.message || 'Failed to load notifications.');
      }
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadNotifications();
  }, [loadNotifications]);

  async function handleMarkRead(id) {
    setError('');
    setStatusMessage('');
    try {
      await apiRequest(`/notifications/${id}/read`, { method: 'PATCH' });
      setItems((prev) =>
        prev.map((n) =>
          n.id === id ? { ...n, read_at: n.read_at ?? new Date().toISOString() } : n
        )
      );
      setStatusMessage(`Notification #${id} marked as read.`);
    } catch (err) {
      setError(err?.message || 'Failed to mark notification as read.');
    }
  }

  const safeItems = Array.isArray(items) ? items : [];

  return (
    <div>
      <div className="uniteam-row">
        <h2>Notifications</h2>
        <button type="button" onClick={loadNotifications} disabled={loading}>
          {loading ? 'Refreshing...' : 'Refresh'}
        </button>
      </div>

      {statusMessage && <p className="uniteam-status">{statusMessage}</p>}
      {error && (
        <p role="alert" className="uniteam-error">
          {error}
        </p>
      )}

      {loading && safeItems.length === 0 ? (
        <p>Loading notifications...</p>
      ) : safeItems.length === 0 ? (
        <p>No notifications returned yet.</p>
      ) : (
        <ul className="uniteam-list">
          {safeItems.map((item, idx) => {
            const isRead = Boolean(item?.read_at);
            return (
              <li key={item?.id ?? idx} className="uniteam-list-item">
                <div>
                  <strong>{item?.title || item?.type || 'Notification'}</strong>
                  <div>{item?.message || item?.body || ''}</div>
                  <small>{isRead ? 'Read' : 'Unread'}</small>
                </div>
                {item?.id && !isRead && (
                  <button type="button" onClick={() => handleMarkRead(item.id)}>
                    Mark Read
                  </button>
                )}
              </li>
            );
          })}
        </ul>
      )}
    </div>
  );
}