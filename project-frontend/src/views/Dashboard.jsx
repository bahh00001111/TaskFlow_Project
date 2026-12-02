import { useEffect, useState } from "react";
import axiosClient from "../api/axios";
import { useStateContext } from "../contexts/ContextProvider";

export default function Dashboard() {
  const { user } = useStateContext();

  // ១. Stats ចាស់សម្រាប់ User ផ្ទាល់ខ្លួន
  const [stats, setStats] = useState({
    total_projects: 0,
    total_tasks: 0,
    completed_tasks: 0,
    in_progress_tasks: 0,
    to_do_tasks: 0,
  });
  const [loading, setLoading] = useState(true);

  // ២. States សម្រាប់ Admin (បង្ហាញតែពេល user?.role === 'admin')
  const [adminStats, setAdminStats] = useState(null);
  const [users, setUsers] = useState([]);
  const [search, setSearch] = useState("");
  const [roleFilter, setRoleFilter] = useState("");
  const [adminLoading, setAdminLoading] = useState(false);
  const [busyUserId, setBusyUserId] = useState(null);
  const [feedbackMsg, setFeedbackMsg] = useState("");
  const [errorMsg, setErrorMsg] = useState("");

  // ទាញ stats ចាស់
  useEffect(() => {
    axiosClient
      .get("/dashboard/stats")
      .then(({ data }) => {
        setStats(data.data);
        setLoading(false);
      })
      .catch(() => {
        setLoading(false);
      });
  }, []);

  // Helper ទាញ Admin Stats
  const fetchAdminStats = async () => {
    const { data } = await axiosClient.get("/admin/stats");
    setAdminStats(data.data);
  };

  // Helper ទាញ Users list
  const fetchUsers = async (searchVal = search, roleVal = roleFilter) => {
    const params = {};
    if (searchVal.trim() !== "") params.search = searchVal.trim();
    if (roleVal !== "") params.role = roleVal;

    const { data } = await axiosClient.get("/admin/users", { params });
    const list = Array.isArray(data?.data?.data) ? data.data.data : [];
    setUsers(list);
  };

  // ទាញទិន្នន័យ Admin តែពេល user ជា 'admin'
  useEffect(() => {
    if (user?.role !== "admin") return;

    setAdminLoading(true);
    setErrorMsg("");
    Promise.all([fetchAdminStats(), fetchUsers()])
      .catch((err) => {
        setErrorMsg(
          err?.response?.data?.message || "មិនអាចទាញទិន្នន័យ Admin បានទេ។",
        );
      })
      .finally(() => {
        setAdminLoading(false);
      });
  }, [user?.role]);

  const handleFilterSubmit = async (e) => {
    e.preventDefault();
    setAdminLoading(true);
    setErrorMsg("");
    try {
      await fetchUsers(search, roleFilter);
    } catch (err) {
      setErrorMsg(err?.response?.data?.message || "Filter បរាជ័យ។");
    } finally {
      setAdminLoading(false);
    }
  };

  const handleRoleChange = async (targetUserId, newRole) => {
    setBusyUserId(targetUserId);
    setFeedbackMsg("");
    setErrorMsg("");
    try {
      await axiosClient.patch(`/admin/users/${targetUserId}/role`, {
        role: newRole,
      });
      setFeedbackMsg("បានប្ដូរ Role ជោគជ័យ។");
      await Promise.all([fetchUsers(), fetchAdminStats()]);
    } catch (err) {
      setErrorMsg(err?.response?.data?.message || "មិនអាចប្ដូរ Role បានទេ។");
    } finally {
      setBusyUserId(null);
    }
  };

  const handleStatusToggle = async (targetUser) => {
    setBusyUserId(targetUser.id);
    setFeedbackMsg("");
    setErrorMsg("");
    try {
      await axiosClient.patch(`/admin/users/${targetUser.id}/status`, {
        is_active: !targetUser.is_active,
      });
      setFeedbackMsg("បានកែប្រែស្ថានភាពគណនីជោគជ័យ។");
      await Promise.all([fetchUsers(), fetchAdminStats()]);
    } catch (err) {
      setErrorMsg(
        err?.response?.data?.message || "មិនអាចកែប្រែស្ថានភាពគណនីបានទេ។",
      );
    } finally {
      setBusyUserId(null);
    }
  };

  if (loading) {
    return (
      <p style={{ textAlign: "center", padding: "20px" }}>
        Loading dashboard data...
      </p>
    );
  }

  return (
    <div>
      <h1>Dashboard Overview</h1>
      <p style={{ color: "#666", marginBottom: "20px" }}>
        Welcome back! Here is a summary of your projects and tasks.
      </p>

      {/* Stats Cards Grid ចាស់របស់ User */}
      <div
        style={{
          display: "grid",
          gridTemplateColumns: "repeat(auto-fit, minmax(200px, 1fr))",
          gap: "20px",
          marginBottom: "30px",
        }}
      >
        <div
          style={{
            background: "white",
            padding: "20px",
            borderRadius: "8px",
            boxShadow: "0 1px 3px rgba(0,0,0,0.1)",
            borderLeft: "5px solid #1976d2",
          }}
        >
          <h4 style={{ margin: "0 0 10px 0", color: "#555" }}>
            Total Projects
          </h4>
          <h2 style={{ margin: 0, color: "#1976d2" }}>
            {stats.total_projects}
          </h2>
        </div>

        <div
          style={{
            background: "white",
            padding: "20px",
            borderRadius: "8px",
            boxShadow: "0 1px 3px rgba(0,0,0,0.1)",
            borderLeft: "5px solid #ff9800",
          }}
        >
          <h4 style={{ margin: "0 0 10px 0", color: "#555" }}>Total Tasks</h4>
          <h2 style={{ margin: 0, color: "#ff9800" }}>{stats.total_tasks}</h2>
        </div>

        <div
          style={{
            background: "white",
            padding: "20px",
            borderRadius: "8px",
            boxShadow: "0 1px 3px rgba(0,0,0,0.1)",
            borderLeft: "5px solid #2e7d32",
          }}
        >
          <h4 style={{ margin: "0 0 10px 0", color: "#555" }}>
            Completed Tasks
          </h4>
          <h2 style={{ margin: 0, color: "#2e7d32" }}>
            {stats.completed_tasks}
          </h2>
        </div>

        <div
          style={{
            background: "white",
            padding: "20px",
            borderRadius: "8px",
            boxShadow: "0 1px 3px rgba(0,0,0,0.1)",
            borderLeft: "5px solid #0288d1",
          }}
        >
          <h4 style={{ margin: "0 0 10px 0", color: "#555" }}>In Progress</h4>
          <h2 style={{ margin: 0, color: "#0288d1" }}>
            {stats.in_progress_tasks}
          </h2>
        </div>

        <div
          style={{
            background: "white",
            padding: "20px",
            borderRadius: "8px",
            boxShadow: "0 1px 3px rgba(0,0,0,0.1)",
            borderLeft: "5px solid #f57c00",
          }}
        >
          <h4 style={{ margin: "0 0 10px 0", color: "#555" }}>To Do</h4>
          <h2 style={{ margin: 0, color: "#f57c00" }}>{stats.to_do_tasks}</h2>
        </div>
      </div>

      {/* ផ្នែក Admin៖ បង្ហាញតែពេល user?.role === 'admin' */}
      {user?.role === "admin" && (
        <div
          style={{
            marginTop: "36px",
            paddingTop: "24px",
            borderTop: "2px solid #e0e0e0",
          }}
        >
          <h2>Admin Panel & User Management</h2>

          {feedbackMsg && (
            <div
              style={{
                padding: "10px",
                marginBottom: "12px",
                background: "#e6f7ed",
                color: "#137333",
                borderRadius: "6px",
              }}
            >
              {feedbackMsg}
            </div>
          )}

          {errorMsg && (
            <div
              style={{
                padding: "10px",
                marginBottom: "12px",
                background: "#fdecea",
                color: "#c5221f",
                borderRadius: "6px",
              }}
            >
              {errorMsg}
            </div>
          )}

          {/* System Stats Cards */}
          {adminStats && (
            <div
              style={{
                display: "grid",
                gridTemplateColumns: "repeat(auto-fit, minmax(220px, 1fr))",
                gap: "16px",
                marginBottom: "20px",
              }}
            >
              <div
                style={{
                  background: "white",
                  padding: "16px",
                  borderRadius: "8px",
                  boxShadow: "0 1px 3px rgba(0,0,0,0.1)",
                  borderLeft: "5px solid #673ab7",
                }}
              >
                <h4 style={{ margin: "0 0 8px 0" }}>System Users</h4>
                <h2 style={{ margin: "0 0 6px 0" }}>
                  {adminStats.users.total}
                </h2>
                <small>
                  Active: {adminStats.users.active} | Inactive:{" "}
                  {adminStats.users.inactive}
                </small>
                <div>
                  <small>
                    Admin: {adminStats.users.by_role.admin} | Manager:{" "}
                    {adminStats.users.by_role.manager} | Member:{" "}
                    {adminStats.users.by_role.member}
                  </small>
                </div>
              </div>

              <div
                style={{
                  background: "white",
                  padding: "16px",
                  borderRadius: "8px",
                  boxShadow: "0 1px 3px rgba(0,0,0,0.1)",
                  borderLeft: "5px solid #009688",
                }}
              >
                <h4 style={{ margin: "0 0 8px 0" }}>All Projects (System)</h4>
                <h2 style={{ margin: 0 }}>{adminStats.projects.total}</h2>
              </div>

              <div
                style={{
                  background: "white",
                  padding: "16px",
                  borderRadius: "8px",
                  boxShadow: "0 1px 3px rgba(0,0,0,0.1)",
                  borderLeft: "5px solid #e91e63",
                }}
              >
                <h4 style={{ margin: "0 0 8px 0" }}>All Tasks (System)</h4>
                <h2 style={{ margin: "0 0 6px 0" }}>
                  {adminStats.tasks.total}
                </h2>
                <small>
                  Done: {adminStats.tasks.completed} | In Progress:{" "}
                  {adminStats.tasks.in_progress} | To Do:{" "}
                  {adminStats.tasks.to_do}
                </small>
              </div>
            </div>
          )}

          {/* Search & Filter */}
          <form
            onSubmit={handleFilterSubmit}
            style={{
              display: "flex",
              gap: "10px",
              marginBottom: "14px",
              flexWrap: "wrap",
            }}
          >
            <input
              type="text"
              placeholder="ស្វែងរកឈ្មោះ ឬ Email..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              style={{ padding: "8px", flex: 1, minWidth: "200px" }}
            />
            <select
              value={roleFilter}
              onChange={(e) => setRoleFilter(e.target.value)}
              style={{ padding: "8px" }}
            >
              <option value="">All Roles</option>
              <option value="admin">Admin</option>
              <option value="manager">Manager</option>
              <option value="member">Member</option>
            </select>
            <button
              type="submit"
              style={{ padding: "8px 14px", cursor: "pointer" }}
            >
              Search / Filter
            </button>
          </form>

          {/* Users Table */}
          {adminLoading ? (
            <p>Loading users...</p>
          ) : (
            <div style={{ overflowX: "auto" }}>
              <table
                width="100%"
                cellPadding="10"
                style={{
                  background: "white",
                  borderCollapse: "collapse",
                  boxShadow: "0 1px 3px rgba(0,0,0,0.1)",
                }}
              >
                <thead>
                  <tr
                    style={{
                      background: "#f5f5f5",
                      textAlign: "left",
                    }}
                  >
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Projects</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  {users.length === 0 ? (
                    <tr>
                      <td colSpan="7" style={{ textAlign: "center" }}>
                        គ្មាន User ទេ។
                      </td>
                    </tr>
                  ) : (
                    users.map((u) => {
                      const isSelf = user?.id === u.id;
                      const isBusy = busyUserId === u.id;
                      return (
                        <tr
                          key={u.id}
                          style={{
                            borderTop: "1px solid #eee",
                          }}
                        >
                          <td>{u.id}</td>
                          <td>{u.name}</td>
                          <td>{u.email}</td>
                          <td>{u.projects_count ?? 0}</td>
                          <td>
                            <select
                              value={u.role}
                              disabled={isBusy || isSelf}
                              onChange={(e) =>
                                handleRoleChange(u.id, e.target.value)
                              }
                            >
                              <option value="admin">admin</option>
                              <option value="manager">manager</option>
                              <option value="member">member</option>
                            </select>
                          </td>
                          <td>{u.is_active ? "Active" : "Inactive"}</td>
                          <td>
                            <button
                              type="button"
                              disabled={isBusy || isSelf}
                              onClick={() => handleStatusToggle(u)}
                              style={{
                                cursor: "pointer",
                              }}
                            >
                              {u.is_active ? "Deactivate" : "Activate"}
                            </button>
                          </td>
                        </tr>
                      );
                    })
                  )}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
