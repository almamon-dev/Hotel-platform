"use client";

import { useCallback, useEffect, useState } from "react";
import { DataTable, type DataTableColumn } from "@/components/common/DataTable";
import { apiRequest } from "@/services/auth.service";

export type SecuritySection =
  | "sec:overview"
  | "sec:visitors"
  | "sec:access-keys"
  | "sec:incidents"
  | "sec:guards-patrol"
  | "sec:cctv-emergency"
  | "sec:property-audit";

interface SecurityWorkspaceProps {
  section: SecuritySection;
  onNavigate?: (tab: SecuritySection) => void;
}

interface OverviewData {
  kpis: {
    threat_level: string;
    visitors_inside: number;
    visitors_today: number;
    blacklist_hits: number;
    open_incidents: number;
    active_alarms: number;
    guards_on_duty: number;
    post_shortages: number;
    patrols_missed: number;
    cctv_online: number;
    cctv_offline: number;
    access_exceptions: number;
    keys_issued: number;
    lost_found_open: number;
  };
  alarms: AlarmEvent[];
  incidents: IncidentRow[];
  procedures: EmergencyProcedure[];
}

interface AlarmEvent {
  id: number;
  alarm_code: string;
  source_type: string;
  severity: string;
  location: string;
  zone: string;
  vendor_adapter: string;
  status: string;
  acknowledged_by: string | null;
  assigned_guard: string | null;
  triggered_utc: string;
}

interface VisitorRow {
  id: number;
  full_name: string;
  id_type: string;
  id_number: string;
  host_name: string;
  host_room_no: string | null;
  visitor_type: string;
  badge_code: string | null;
  status: string;
  check_in_utc: string | null;
}

interface BlacklistRow {
  id: number;
  full_name: string;
  id_number: string;
  reason: string;
  severity: string;
}

interface AccessDevice {
  id: number;
  device_code: string;
  name: string;
  location: string;
  zone: string;
  device_type: string;
  vendor_adapter: string;
  status: string;
}

interface AccessLogRow {
  id: number;
  actor_name: string;
  actor_type: string;
  method: string;
  result: string;
  reason: string | null;
  event_utc: string;
}

interface KeyRow {
  id: number;
  key_code: string;
  key_type: string;
  label: string;
  room_or_zone: string;
  status: string;
  current_holder: string | null;
  last_reason: string | null;
}

interface IncidentRow {
  id: number;
  incident_code: string;
  category: string;
  severity: string;
  title: string;
  location: string;
  status: string;
  gm_escalated: boolean;
  resolution_notes: string | null;
  reported_utc: string;
}

interface GuardPost {
  id: number;
  post_code: string;
  name: string;
  location: string;
  required_guards: number;
  active_guards: number;
  shift_name: string;
  status: string;
}

interface GuardRow {
  id: number;
  badge_no: string;
  full_name: string;
  vendor_type: string;
  shift_name: string;
  duty_status: string;
  equipment_issued: string | null;
  license_expiry: string | null;
}

interface PatrolRoute {
  id: number;
  route_code: string;
  name: string;
  frequency_minutes: number;
  missed_count: number;
  status: string;
  last_completed_utc: string | null;
}

interface CctvCamera {
  id: number;
  camera_code: string;
  name: string;
  location: string;
  zone: string;
  status: string;
  recording_status: string;
  retention_days: number;
  is_blind_spot_flagged: boolean;
}

interface SafetyEquipment {
  id: number;
  equip_code: string;
  equip_type: string;
  location: string;
  next_due: string | null;
  status: string;
}

interface EmergencyProcedure {
  id: number;
  emergency_type: string;
  title: string;
  assembly_point: string;
  floor_warden: string | null;
}

interface PropertyLogRow {
  id: number;
  record_type: string;
  reference_code: string;
  subject_name: string;
  item_or_plate: string;
  location_or_slot: string | null;
  status: string;
  logged_utc: string;
}

interface AuditLogRow {
  id: number;
  actor: string;
  role: string | null;
  action: string;
  target_type: string;
  details: string | null;
  created_at: string;
}

export function SecurityWorkspace({ section }: SecurityWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [banner, setBanner] = useState<string | null>(null);

  const [overview, setOverview] = useState<OverviewData | null>(null);
  const [visitors, setVisitors] = useState<VisitorRow[]>([]);
  const [blacklist, setBlacklist] = useState<BlacklistRow[]>([]);
  const [devices, setDevices] = useState<AccessDevice[]>([]);
  const [accessLogs, setAccessLogs] = useState<AccessLogRow[]>([]);
  const [keys, setKeys] = useState<KeyRow[]>([]);
  const [incidents, setIncidents] = useState<IncidentRow[]>([]);
  const [posts, setPosts] = useState<GuardPost[]>([]);
  const [guards, setGuards] = useState<GuardRow[]>([]);
  const [patrols, setPatrols] = useState<PatrolRoute[]>([]);
  const [cameras, setCameras] = useState<CctvCamera[]>([]);
  const [equipment, setEquipment] = useState<SafetyEquipment[]>([]);
  const [propertyLogs, setPropertyLogs] = useState<PropertyLogRow[]>([]);
  const [auditLogs, setAuditLogs] = useState<AuditLogRow[]>([]);

  // Forms
  const [vName, setVName] = useState("");
  const [vIdNo, setVIdNo] = useState("");
  const [vPhoto, setVPhoto] = useState("https://api.dicebear.com/9.x/initials/svg?seed=VIS");
  const [vHost, setVHost] = useState("");
  const [vRoom, setVRoom] = useState("");
  const [vPurpose, setVPurpose] = useState("Guest Visit");
  const [vHostApproved, setVHostApproved] = useState(true);

  const [incTitle, setIncTitle] = useState("");
  const [incCategory, setIncCategory] = useState("suspicious");
  const [incSeverity, setIncSeverity] = useState("medium");
  const [incLocation, setIncLocation] = useState("");
  const [incDesc, setIncDesc] = useState("");

  const [propType, setPropType] = useState("lost_found");
  const [propSubject, setPropSubject] = useState("");
  const [propItem, setPropItem] = useState("");
  const [propSlot, setPropSlot] = useState("");

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "sec:overview") {
        const res = await apiRequest<OverviewData>("/security/overview");
        setOverview(res);
      } else if (section === "sec:visitors") {
        const res = await apiRequest<{ visitors: VisitorRow[]; blacklist: BlacklistRow[] }>("/security/visitors");
        setVisitors(res.visitors);
        setBlacklist(res.blacklist);
      } else if (section === "sec:access-keys") {
        const [acc, keyRes] = await Promise.all([
          apiRequest<{ devices: AccessDevice[]; logs: AccessLogRow[] }>("/security/access"),
          apiRequest<{ keys: KeyRow[] }>("/security/keys"),
        ]);
        setDevices(acc.devices);
        setAccessLogs(acc.logs);
        setKeys(keyRes.keys);
      } else if (section === "sec:incidents") {
        const res = await apiRequest<{ incidents: IncidentRow[] }>("/security/incidents");
        setIncidents(res.incidents);
      } else if (section === "sec:guards-patrol") {
        const res = await apiRequest<{ posts: GuardPost[]; guards: GuardRow[]; patrols: PatrolRoute[] }>("/security/guards-patrol");
        setPosts(res.posts);
        setGuards(res.guards);
        setPatrols(res.patrols);
      } else if (section === "sec:cctv-emergency") {
        const res = await apiRequest<{ cameras: CctvCamera[]; equipment: SafetyEquipment[] }>("/security/cctv-emergency");
        setCameras(res.cameras);
        setEquipment(res.equipment);
      } else if (section === "sec:property-audit") {
        const res = await apiRequest<{ property_logs: PropertyLogRow[]; audit_logs: AuditLogRow[] }>("/security/property-audit");
        setPropertyLogs(res.property_logs);
        setAuditLogs(res.audit_logs);
      }
    } catch (e) {
      setError(e instanceof Error ? e.message : "Failed to load security data");
    } finally {
      setLoading(false);
    }
  }, [section]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  const handleAlarmAction = async (alarmId: number, status: "acknowledged" | "dispatched" | "resolved") => {
    try {
      await apiRequest(`/security/alarms/${alarmId}/update`, {
        method: "POST",
        body: JSON.stringify({
          status,
          assigned_guard: status === "dispatched" ? "Md. Karim Uddin" : undefined,
          note: `Control Room marked ${status}`,
        }),
      });
      setBanner(`Alarm #${alarmId} updated to ${status}.`);
      await loadSection();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Failed to update alarm");
    }
  };

  const handleRegisterVisitor = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setBanner(null);
    try {
      const res = await apiRequest<{ status: string; badge_code?: string; blacklist_reason?: string }>("/security/visitors", {
        method: "POST",
        body: JSON.stringify({
          full_name: vName,
          id_number: vIdNo,
          photo_url: vPhoto,
          host_type: vRoom ? "guest" : "staff",
          host_name: vHost,
          host_room_no: vRoom || null,
          host_approved: vHostApproved,
          purpose: vPurpose,
        }),
      });
      setBanner(`Visitor registered: ${res.status}${res.badge_code ? ` (${res.badge_code})` : ""}`);
      setVName("");
      setVIdNo("");
      setVHost("");
      setVRoom("");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Visitor registration blocked");
      await loadSection();
    }
  };

  const handleCheckoutVisitor = async (id: number) => {
    await apiRequest(`/security/visitors/${id}/checkout`, { method: "POST" });
    setBanner(`Visitor #${id} checked out.`);
    await loadSection();
  };

  const handleEmergencyLock = async (mode: "unlock" | "lockdown") => {
    await apiRequest("/security/access/emergency-toggle", {
      method: "POST",
      body: JSON.stringify({ mode }),
    });
    setBanner(`Emergency door ${mode} executed & logged.`);
    await loadSection();
  };

  const handleKeyAction = async (keyId: number, action: "issue" | "return" | "master_use") => {
    const reason = action === "return" ? "Returned to security cabinet" : "Authorized duty use";
    await apiRequest(`/security/keys/${keyId}/action`, {
      method: "POST",
      body: JSON.stringify({
        action,
        holder_name: "Duty Supervisor Rahim",
        reason,
      }),
    });
    setBanner(`Key #${keyId} ${action} recorded in audit log.`);
    await loadSection();
  };

  const handleCreateIncident = async (e: React.FormEvent) => {
    e.preventDefault();
    await apiRequest("/security/incidents", {
      method: "POST",
      body: JSON.stringify({
        title: incTitle,
        category: incCategory,
        severity: incSeverity,
        location: incLocation,
        description: incDesc,
      }),
    });
    setBanner("Incident registered (cannot be deleted; audit logged).");
    setIncTitle("");
    setIncLocation("");
    setIncDesc("");
    await loadSection();
  };

  const handleTransitionIncident = async (id: number, status: "investigating" | "resolved" | "closed") => {
    const notes = status === "investigating" ? undefined : "Verified & resolved by Security Supervisor";
    await apiRequest(`/security/incidents/${id}/transition`, {
      method: "POST",
      body: JSON.stringify({ status, resolution_notes: notes }),
    });
    setBanner(`Incident #${id} transitioned to ${status}.`);
    await loadSection();
  };

  const handleCompletePatrol = async (id: number) => {
    await apiRequest(`/security/patrols/${id}/complete`, { method: "POST" });
    setBanner(`Patrol route #${id} QR checkpoints verified.`);
    await loadSection();
  };

  const handleCreatePropertyLog = async (e: React.FormEvent) => {
    e.preventDefault();
    await apiRequest("/security/property-logs", {
      method: "POST",
      body: JSON.stringify({
        record_type: propType,
        subject_name: propSubject,
        item_or_plate: propItem,
        location_or_slot: propSlot,
      }),
    });
    setBanner("Property / Parking entry logged.");
    setPropSubject("");
    setPropItem("");
    setPropSlot("");
    await loadSection();
  };

  const alarmCols: DataTableColumn<AlarmEvent>[] = [
    { key: "alarm_code", header: "Code", render: (r) => <span className="font-mono text-xs">{r.alarm_code}</span> },
    { key: "source_type", header: "Alert", render: (r) => <span className="capitalize font-medium">{r.source_type.replace("_", " ")}</span> },
    {
      key: "severity",
      header: "Severity",
      render: (r) => (
        <span className={`px-2 py-0.5 rounded text-xs font-semibold ${r.severity === "critical" ? "bg-red-100 text-red-700" : r.severity === "high" ? "bg-amber-100 text-amber-800" : "bg-slate-100 text-slate-700"}`}>
          {r.severity.toUpperCase()}
        </span>
      ),
    },
    { key: "location", header: "Location", render: (r) => `${r.location} (${r.vendor_adapter})` },
    { key: "status", header: "Status", render: (r) => <span className="capitalize">{r.status}</span> },
    {
      key: "actions",
      header: "Control Action",
      render: (r) =>
        r.status !== "resolved" ? (
          <div className="flex gap-1.5">
            {r.status === "active" && (
              <button onClick={() => handleAlarmAction(r.id, "acknowledged")} className="px-2 py-1 text-xs rounded bg-amber-600 text-white">Ack</button>
            )}
            <button onClick={() => handleAlarmAction(r.id, "dispatched")} className="px-2 py-1 text-xs rounded bg-blue-600 text-white">Dispatch</button>
            <button onClick={() => handleAlarmAction(r.id, "resolved")} className="px-2 py-1 text-xs rounded bg-emerald-600 text-white">Resolve</button>
          </div>
        ) : (
          <span className="text-xs text-slate-400">Closed</span>
        ),
    },
  ];

  return (
    <div className="space-y-6">
      {banner && <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800">{banner}</div>}
      {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700">{error}</div>}
      {loading && <div className="text-sm text-slate-500">Loading Security Command Center...</div>}

      {!loading && section === "sec:overview" && overview && (
        <div className="space-y-6">
          <div className="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div className={`rounded-xl border p-4 ${overview.kpis.threat_level === "EMERGENCY" ? "bg-red-50 border-red-300" : overview.kpis.threat_level === "ELEVATED" ? "bg-amber-50 border-amber-300" : "bg-emerald-50 border-emerald-200"}`}>
              <div className="text-xs text-slate-500">Security Threat Level</div>
              <div className="text-xl font-bold mt-1">{overview.kpis.threat_level}</div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Visitors Inside / Blacklist</div>
              <div className="text-xl font-bold mt-1">{overview.kpis.visitors_inside} / <span className="text-red-600">{overview.kpis.blacklist_hits}</span></div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Open Incidents / Alarms</div>
              <div className="text-xl font-bold mt-1">{overview.kpis.open_incidents} / <span className="text-amber-600">{overview.kpis.active_alarms}</span></div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Guards On Duty / Shortages</div>
              <div className="text-xl font-bold mt-1">{overview.kpis.guards_on_duty} / <span className="text-red-600">{overview.kpis.post_shortages}</span></div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">CCTV Online / Offline</div>
              <div className="text-xl font-bold mt-1">{overview.kpis.cctv_online} / <span className="text-red-600">{overview.kpis.cctv_offline}</span></div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Missed Patrols</div>
              <div className="text-xl font-bold mt-1 text-amber-700">{overview.kpis.patrols_missed}</div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Access Exceptions</div>
              <div className="text-xl font-bold mt-1 text-red-700">{overview.kpis.access_exceptions}</div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Keys Issued Out</div>
              <div className="text-xl font-bold mt-1">{overview.kpis.keys_issued}</div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Lost & Found Open</div>
              <div className="text-xl font-bold mt-1">{overview.kpis.lost_found_open}</div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Visitors Registered Today</div>
              <div className="text-xl font-bold mt-1">{overview.kpis.visitors_today}</div>
            </div>
          </div>

          <div className="rounded-xl border bg-white p-4 space-y-3">
            <h3 className="font-semibold text-slate-900">Control Room Live Alarms (Normalized Hardware & IoT Feed)</h3>
            <DataTable data={overview.alarms} columns={alarmCols} emptyTitle="No active alarms" />
          </div>
        </div>
      )}

      {!loading && section === "sec:visitors" && (
        <div className="space-y-6">
          <form onSubmit={handleRegisterVisitor} className="rounded-xl border bg-white p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
            <input value={vName} onChange={(e) => setVName(e.target.value)} placeholder="Visitor Full Name" required className="border rounded px-3 py-2 text-sm" />
            <input value={vIdNo} onChange={(e) => setVIdNo(e.target.value)} placeholder="NID / Passport No (mandatory)" required className="border rounded px-3 py-2 text-sm" />
            <input value={vPhoto} onChange={(e) => setVPhoto(e.target.value)} placeholder="Photo URL (mandatory)" required className="border rounded px-3 py-2 text-sm" />
            <input value={vHost} onChange={(e) => setVHost(e.target.value)} placeholder="Host Name (Guest / Staff)" required className="border rounded px-3 py-2 text-sm" />
            <input value={vRoom} onChange={(e) => setVRoom(e.target.value)} placeholder="Guest Room No (optional)" className="border rounded px-3 py-2 text-sm" />
            <input value={vPurpose} onChange={(e) => setVPurpose(e.target.value)} placeholder="Purpose" required className="border rounded px-3 py-2 text-sm" />
            <label className="flex items-center gap-2 text-sm text-slate-700">
              <input type="checkbox" checked={vHostApproved} onChange={(e) => setVHostApproved(e.target.checked)} />
              Host Approved
            </label>
            <button type="submit" className="rounded bg-slate-900 text-white px-4 py-2 text-sm font-medium">Register & Screen Blacklist</button>
          </form>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Visitor Log (ID + Photo + Blacklist Screening)</h3>
            <DataTable
              data={visitors}
              columns={[
                { key: "full_name", header: "Visitor", render: (r) => `${r.full_name} (${r.id_number})` },
                { key: "host_name", header: "Host", render: (r) => r.host_room_no ? `${r.host_name} · Rm ${r.host_room_no}` : r.host_name },
                { key: "badge_code", header: "Badge", render: (r) => r.badge_code ?? "-" },
                { key: "status", header: "Status", render: (r) => <span className={`text-xs font-semibold px-2 py-0.5 rounded ${r.status === "denied_blacklist" ? "bg-red-100 text-red-700" : "bg-slate-100"}`}>{r.status}</span> },
                { key: "act", header: "Action", render: (r) => r.status === "checked_in" ? <button onClick={() => handleCheckoutVisitor(r.id)} className="px-2 py-1 text-xs rounded bg-slate-800 text-white">Check Out</button> : "-" },
              ]}
              emptyTitle="No visitors logged"
            />
          </div>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3 text-red-700">Active Security Blacklist</h3>
            <DataTable
              data={blacklist}
              columns={[
                { key: "full_name", header: "Name", render: (r) => r.full_name },
                { key: "id_number", header: "ID Number", render: (r) => r.id_number },
                { key: "reason", header: "Reason", render: (r) => r.reason },
                { key: "severity", header: "Severity", render: (r) => r.severity.toUpperCase() },
              ]}
              emptyTitle="No blacklist records"
            />
          </div>
        </div>
      )}

      {!loading && section === "sec:access-keys" && (
        <div className="space-y-6">
          <div className="flex gap-3">
            <button onClick={() => handleEmergencyLock("unlock")} className="px-4 py-2 rounded bg-amber-600 text-white text-sm font-medium">Emergency Fire Unlock All Doors</button>
            <button onClick={() => handleEmergencyLock("lockdown")} className="px-4 py-2 rounded bg-red-700 text-white text-sm font-medium">Security Lockdown All Doors</button>
          </div>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Smart Doors & Fire Panels (Vendor Adapter Layer)</h3>
            <DataTable
              data={devices}
              columns={[
                { key: "device_code", header: "Code", render: (r) => r.device_code },
                { key: "name", header: "Device", render: (r) => `${r.name} (${r.location})` },
                { key: "vendor_adapter", header: "Adapter", render: (r) => r.vendor_adapter },
                { key: "status", header: "State", render: (r) => <span className="font-semibold uppercase text-xs">{r.status}</span> },
              ]}
              emptyTitle="No devices registered"
            />
          </div>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Key & Master Key Registry</h3>
            <DataTable
              data={keys}
              columns={[
                { key: "key_code", header: "Key", render: (r) => `${r.key_code} — ${r.label}` },
                { key: "key_type", header: "Type", render: (r) => r.key_type },
                { key: "status", header: "Status", render: (r) => r.status },
                { key: "current_holder", header: "Holder", render: (r) => r.current_holder ?? "-" },
                {
                  key: "action",
                  header: "Action",
                  render: (r) => r.status === "available"
                    ? <button onClick={() => handleKeyAction(r.id, r.key_type === "master_key" ? "master_use" : "issue")} className="px-2 py-1 text-xs rounded bg-slate-900 text-white">Issue</button>
                    : <button onClick={() => handleKeyAction(r.id, "return")} className="px-2 py-1 text-xs rounded bg-emerald-600 text-white">Return</button>,
                },
              ]}
              emptyTitle="No keys in registry"
            />
          </div>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Recent Access Logs</h3>
            <DataTable
              data={accessLogs}
              columns={[
                { key: "actor_name", header: "Actor", render: (r) => `${r.actor_name} (${r.actor_type})` },
                { key: "method", header: "Method", render: (r) => r.method },
                { key: "result", header: "Result", render: (r) => <span className={r.result === "granted" ? "text-emerald-700 font-medium" : "text-red-700 font-semibold"}>{r.result}</span> },
                { key: "reason", header: "Details", render: (r) => r.reason ?? "-" },
              ]}
              emptyTitle="No access logs"
            />
          </div>
        </div>
      )}

      {!loading && section === "sec:incidents" && (
        <div className="space-y-6">
          <form onSubmit={handleCreateIncident} className="rounded-xl border bg-white p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
            <input value={incTitle} onChange={(e) => setIncTitle(e.target.value)} placeholder="Incident Title" required className="border rounded px-3 py-2 text-sm" />
            <select value={incCategory} onChange={(e) => setIncCategory(e.target.value)} className="border rounded px-3 py-2 text-sm">
              <option value="suspicious">Suspicious</option>
              <option value="theft">Theft</option>
              <option value="altercation">Altercation</option>
              <option value="medical">Medical</option>
              <option value="fire">Fire</option>
              <option value="accident">Accident</option>
            </select>
            <select value={incSeverity} onChange={(e) => setIncSeverity(e.target.value)} className="border rounded px-3 py-2 text-sm">
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
              <option value="critical">Critical (Auto GM Escalate)</option>
            </select>
            <input value={incLocation} onChange={(e) => setIncLocation(e.target.value)} placeholder="Location" required className="border rounded px-3 py-2 text-sm" />
            <input value={incDesc} onChange={(e) => setIncDesc(e.target.value)} placeholder="Detailed description & involved parties" required className="md:col-span-3 border rounded px-3 py-2 text-sm" />
            <button type="submit" className="rounded bg-slate-900 text-white px-4 py-2 text-sm font-medium">Log Incident</button>
          </form>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Incident Register (Immutable — Close Only With Resolution)</h3>
            <DataTable
              data={incidents}
              columns={[
                { key: "incident_code", header: "Code", render: (r) => r.incident_code },
                { key: "title", header: "Incident", render: (r) => `${r.title} (${r.location})` },
                { key: "severity", header: "Severity", render: (r) => `${r.severity.toUpperCase()}${r.gm_escalated ? " · GM" : ""}` },
                { key: "status", header: "Status", render: (r) => r.status },
                {
                  key: "actions",
                  header: "Workflow",
                  render: (r) => r.status !== "closed" ? (
                    <div className="flex gap-1.5">
                      {r.status === "open" && <button onClick={() => handleTransitionIncident(r.id, "investigating")} className="px-2 py-1 text-xs rounded bg-blue-600 text-white">Investigate</button>}
                      {r.status !== "resolved" && <button onClick={() => handleTransitionIncident(r.id, "resolved")} className="px-2 py-1 text-xs rounded bg-emerald-600 text-white">Resolve</button>}
                      <button onClick={() => handleTransitionIncident(r.id, "closed")} className="px-2 py-1 text-xs rounded bg-slate-800 text-white">Close</button>
                    </div>
                  ) : "Closed",
                },
              ]}
              emptyTitle="No incidents recorded"
            />
          </div>
        </div>
      )}

      {!loading && section === "sec:guards-patrol" && (
        <div className="space-y-6">
          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Guard Posts & Coverage</h3>
            <DataTable
              data={posts}
              columns={[
                { key: "post_code", header: "Post", render: (r) => `${r.post_code} — ${r.name}` },
                { key: "location", header: "Location", render: (r) => r.location },
                { key: "coverage", header: "Guards", render: (r) => `${r.active_guards} / ${r.required_guards}` },
                { key: "status", header: "Status", render: (r) => <span className={r.status === "shortage" ? "text-red-600 font-semibold" : "text-emerald-700"}>{r.status}</span> },
              ]}
              emptyTitle="No guard posts"
            />
          </div>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Patrol Routes (QR/NFC Checkpoints)</h3>
            <DataTable
              data={patrols}
              columns={[
                { key: "route_code", header: "Route", render: (r) => `${r.route_code} — ${r.name}` },
                { key: "freq", header: "Interval", render: (r) => `${r.frequency_minutes} min` },
                { key: "status", header: "Status", render: (r) => <span className={r.status === "missed_alert" ? "text-red-600 font-semibold" : "text-emerald-700"}>{r.status}</span> },
                { key: "act", header: "Action", render: (r) => <button onClick={() => handleCompletePatrol(r.id)} className="px-2 py-1 text-xs rounded bg-slate-900 text-white">Verify Checkpoints</button> },
              ]}
              emptyTitle="No patrol routes"
            />
          </div>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Active Guard Roster & Equipment</h3>
            <DataTable
              data={guards}
              columns={[
                { key: "badge_no", header: "Badge", render: (r) => r.badge_no },
                { key: "full_name", header: "Guard", render: (r) => `${r.full_name} (${r.vendor_type})` },
                { key: "duty_status", header: "Duty", render: (r) => r.duty_status },
                { key: "equipment_issued", header: "Equipment", render: (r) => r.equipment_issued ?? "-" },
              ]}
              emptyTitle="No guards"
            />
          </div>
        </div>
      )}

      {!loading && section === "sec:cctv-emergency" && (
        <div className="space-y-6">
          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">CCTV Cameras & Recording Health</h3>
            <DataTable
              data={cameras}
              columns={[
                { key: "camera_code", header: "Camera", render: (r) => `${r.camera_code} — ${r.name}` },
                { key: "location", header: "Location", render: (r) => r.location },
                { key: "status", header: "Status", render: (r) => <span className={r.status === "online" ? "text-emerald-700" : "text-red-600 font-semibold"}>{r.status}</span> },
                { key: "recording_status", header: "Recording", render: (r) => `${r.recording_status} (${r.retention_days}d)` },
                { key: "blind", header: "Blind Spot", render: (r) => r.is_blind_spot_flagged ? "Flagged" : "Clear" },
              ]}
              emptyTitle="No cameras configured"
            />
          </div>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Fire & Life-Safety Equipment Inspections</h3>
            <DataTable
              data={equipment}
              columns={[
                { key: "equip_code", header: "Code", render: (r) => r.equip_code },
                { key: "equip_type", header: "Type", render: (r) => r.equip_type },
                { key: "location", header: "Location", render: (r) => r.location },
                { key: "next_due", header: "Next Due", render: (r) => r.next_due ?? "-" },
                { key: "status", header: "Status", render: (r) => r.status },
              ]}
              emptyTitle="No safety equipment"
            />
          </div>
        </div>
      )}

      {!loading && section === "sec:property-audit" && (
        <div className="space-y-6">
          <form onSubmit={handleCreatePropertyLog} className="rounded-xl border bg-white p-4 grid grid-cols-1 md:grid-cols-5 gap-3">
            <select value={propType} onChange={(e) => setPropType(e.target.value)} className="border rounded px-3 py-2 text-sm">
              <option value="lost_found">Lost & Found</option>
              <option value="property_pass">Property Pass</option>
              <option value="parking_valet">Parking / Valet</option>
              <option value="bag_check">Staff/Supplier Bag Check</option>
            </select>
            <input value={propSubject} onChange={(e) => setPropSubject(e.target.value)} placeholder="Person / Guest / Supplier" required className="border rounded px-3 py-2 text-sm" />
            <input value={propItem} onChange={(e) => setPropItem(e.target.value)} placeholder="Item or Vehicle Plate" required className="border rounded px-3 py-2 text-sm" />
            <input value={propSlot} onChange={(e) => setPropSlot(e.target.value)} placeholder="Locker / Parking Slot" className="border rounded px-3 py-2 text-sm" />
            <button type="submit" className="rounded bg-slate-900 text-white px-4 py-2 text-sm font-medium">Log Entry</button>
          </form>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Lost & Found, Property Pass & Parking</h3>
            <DataTable
              data={propertyLogs}
              columns={[
                { key: "reference_code", header: "Ref", render: (r) => r.reference_code },
                { key: "record_type", header: "Type", render: (r) => r.record_type },
                { key: "subject_name", header: "Subject", render: (r) => r.subject_name },
                { key: "item_or_plate", header: "Item / Plate", render: (r) => r.item_or_plate },
                { key: "status", header: "Status", render: (r) => r.status },
              ]}
              emptyTitle="No property/parking logs"
            />
          </div>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Security Immutable Audit Trail</h3>
            <DataTable
              data={auditLogs}
              columns={[
                { key: "actor", header: "Actor", render: (r) => `${r.actor} (${r.role ?? "staff"})` },
                { key: "action", header: "Action", render: (r) => r.action },
                { key: "details", header: "Details", render: (r) => r.details ?? "-" },
                { key: "created_at", header: "UTC Time", render: (r) => r.created_at },
              ]}
              emptyTitle="No audit logs yet"
            />
          </div>
        </div>
      )}
    </div>
  );
}

