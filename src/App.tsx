import React, { useState, useEffect } from "react";
import { 
  Users, Calendar, CheckSquare, CreditCard, Megaphone, 
  LogOut, Clock, User, Plus, Search, Pencil, Trash2, X, 
  ArrowRight, Sun, Moon, Info, Car, AlertTriangle, Shield, CheckCircle2,
  PlusCircle
} from "lucide-react";
import { Hero } from "@/components/ui/animated-hero";
import { Button } from "@/components/ui/button";

// --- API Helpers ---
const API_BASE = "/api";

async function apiFetch(endpoint: string, options: any = {}) {
  options.credentials = 'include'; // For PHP sessions
  if (options.body && typeof options.body === 'object') {
    options.body = JSON.stringify(options.body);
    options.headers = {
      ...options.headers,
      'Content-Type': 'application/json'
    };
  }
  const response = await fetch(`${API_BASE}${endpoint}`, options);
  if (!response.ok) {
    const errorData = await response.json().catch(() => ({}));
    throw new Error(errorData.message || `API error: ${response.status}`);
  }
  return response.json();
}

export default function App() {
  // --- Global States ---
  const [user, setUser] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [route, setRoute] = useState("login"); // login, admin-dashboard, admin-mahasiswa, admin-dosen, admin-jadwal, admin-absensi, admin-parkir, admin-pembayaran, admin-pengumuman, mahasiswa-dashboard
  const [darkMode, setDarkMode] = useState(false);
  const [notification, setNotification] = useState<{ type: "success" | "danger" | "info"; message: string } | null>(null);

  // --- CRUD States ---
  const [searchQuery, setSearchQuery] = useState("");
  const [dashboardData, setDashboardData] = useState<any>(null);
  const [students, setStudents] = useState<any[]>([]);
  const [lecturers, setLecturers] = useState<any[]>([]);
  const [schedules, setSchedules] = useState<any[]>([]);
  const [attendance, setAttendance] = useState<any[]>([]);
  const [parking, setParking] = useState<any[]>([]);
  const [billing, setBilling] = useState<any[]>([]);
  const [announcements, setAnnouncements] = useState<any[]>([]);

  // --- Modal States ---
  const [modalOpen, setModalOpen] = useState<"add" | "edit" | null>(null);
  const [selectedItem, setSelectedItem] = useState<any>(null);

  // --- Form Input States (Generic) ---
  const [formData, setFormData] = useState<any>({});

  // Show temporary notification
  const showNotif = (message: string, type: "success" | "danger" | "info" = "success") => {
    setNotification({ message, type });
    setTimeout(() => setNotification(null), 4000);
  };

  // Check login session on mount
  useEffect(() => {
    apiFetch("/auth.php")
      .then(res => {
        if (res.success && res.user) {
          setUser(res.user);
          setRoute(res.user.role === "admin" ? "admin-dashboard" : "mahasiswa-dashboard");
        }
      })
      .catch(() => {
        setUser(null);
        setRoute("login");
      })
      .finally(() => setLoading(false));
  }, []);

  // Fetch data depending on active route
  useEffect(() => {
    if (!user) return;

    if (route === "admin-dashboard") {
      apiFetch("/dashboard.php").then(res => setDashboardData(res)).catch(err => showNotif(err.message, "danger"));
    } else if (route === "admin-mahasiswa") {
      fetchStudents();
    } else if (route === "admin-dosen") {
      fetchLecturers();
    } else if (route === "admin-jadwal") {
      fetchSchedules();
      fetchLecturers(); // Needed for dropdown selection
    } else if (route === "admin-absensi") {
      fetchAttendance();
      fetchStudents();
      fetchSchedules();
    } else if (route === "admin-parkir") {
      fetchParking();
    } else if (route === "admin-pembayaran") {
      fetchBilling();
      fetchStudents();
    } else if (route === "admin-pengumuman") {
      fetchAnnouncements();
    } else if (route === "mahasiswa-dashboard") {
      fetchStudentDashboard();
    }
  }, [route, user]);

  // Fetch functions
  const fetchStudents = (query = searchQuery) => {
    apiFetch(`/mahasiswa.php?cari=${encodeURIComponent(query)}`)
      .then(res => setStudents(res.data))
      .catch(err => showNotif(err.message, "danger"));
  };

  const fetchLecturers = (query = searchQuery) => {
    apiFetch(`/dosen.php?cari=${encodeURIComponent(query)}`)
      .then(res => setLecturers(res.data))
      .catch(err => showNotif(err.message, "danger"));
  };

  const fetchSchedules = (query = searchQuery) => {
    apiFetch(`/jadwal.php?cari=${encodeURIComponent(query)}`)
      .then(res => setSchedules(res.data))
      .catch(err => showNotif(err.message, "danger"));
  };

  const fetchAttendance = (query = searchQuery, date = "") => {
    apiFetch(`/absensi.php?cari=${encodeURIComponent(query)}&tanggal=${date}`)
      .then(res => setAttendance(res.data))
      .catch(err => showNotif(err.message, "danger"));
  };

  const fetchParking = (query = searchQuery, status = "") => {
    apiFetch(`/parkir.php?cari=${encodeURIComponent(query)}&status=${status}`)
      .then(res => setParking(res.data))
      .catch(err => showNotif(err.message, "danger"));
  };

  const fetchBilling = (query = searchQuery, status = "") => {
    apiFetch(`/pembayaran.php?cari=${encodeURIComponent(query)}&status=${status}`)
      .then(res => setBilling(res.data))
      .catch(err => showNotif(err.message, "danger"));
  };

  const fetchAnnouncements = (query = searchQuery, cat = "") => {
    apiFetch(`/pengumuman.php?cari=${encodeURIComponent(query)}&kategori=${cat}`)
      .then(res => setAnnouncements(res.data))
      .catch(err => showNotif(err.message, "danger"));
  };

  const fetchStudentDashboard = () => {
    // A student fetches schedules, attendance, billing, and announcements tailored to them
    apiFetch("/jadwal.php").then(res => setSchedules(res.data)).catch(() => {});
    apiFetch("/absensi.php").then(res => setAttendance(res.data)).catch(() => {});
    apiFetch("/pembayaran.php").then(res => setBilling(res.data)).catch(() => {});
    apiFetch("/pengumuman.php").then(res => setAnnouncements(res.data)).catch(() => {});
  };

  // --- Auth Handlers ---
  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      const res = await apiFetch("/auth.php", {
        method: "POST",
        body: { username: formData.username, password: formData.password }
      });
      if (res.success) {
        setUser(res.user);
        showNotif("Selamat datang di Smart Campus System!", "success");
        setRoute(res.user.role === "admin" ? "admin-dashboard" : "mahasiswa-dashboard");
        setFormData({});
      }
    } catch (err: any) {
      showNotif(err.message, "danger");
    }
  };

  const handleLogout = async () => {
    try {
      await apiFetch("/auth.php", {
        method: "POST",
        body: { action: "logout" }
      });
      setUser(null);
      setRoute("login");
      showNotif("Anda berhasil keluar.", "info");
    } catch (err: any) {
      showNotif(err.message, "danger");
    }
  };

  // --- CRUD Action Handlers ---
  const handleCreate = async (endpoint: string, refetchFunc: () => void) => {
    try {
      const res = await apiFetch(endpoint, {
        method: "POST",
        body: formData
      });
      showNotif(res.message, "success");
      setModalOpen(null);
      setFormData({});
      refetchFunc();
    } catch (err: any) {
      showNotif(err.message, "danger");
    }
  };

  const handleUpdate = async (endpoint: string, refetchFunc: () => void) => {
    try {
      const res = await apiFetch(endpoint, {
        method: "PUT",
        body: { ...formData, id: selectedItem.id }
      });
      showNotif(res.message, "success");
      setModalOpen(null);
      setSelectedItem(null);
      setFormData({});
      refetchFunc();
    } catch (err: any) {
      showNotif(err.message, "danger");
    }
  };

  const handleDelete = async (endpoint: string, id: number, refetchFunc: () => void) => {
    if (!confirm("Apakah Anda yakin ingin menghapus data ini?")) return;
    try {
      const res = await apiFetch(`${endpoint}?id=${id}`, {
        method: "DELETE"
      });
      showNotif(res.message, "success");
      refetchFunc();
    } catch (err: any) {
      showNotif(err.message, "danger");
    }
  };

  // Custom Quick Actions
  const handleQuickPay = async (id: number) => {
    try {
      const res = await apiFetch("/pembayaran.php", {
        method: "PUT",
        body: { id, action: "quick_pay" }
      });
      showNotif(res.message, "success");
      fetchBilling();
    } catch (err: any) {
      showNotif(err.message, "danger");
    }
  };

  const handleCheckoutVehicle = async (id: number) => {
    try {
      const res = await apiFetch("/parkir.php", {
        method: "PUT",
        body: { id }
      });
      showNotif(res.message, "success");
      fetchParking();
    } catch (err: any) {
      showNotif(err.message, "danger");
    }
  };

  // Format Helper
  const formatRupiah = (num: number) => {
    return new Intl.NumberFormat("id-ID", {
      style: "currency",
      currency: "IDR",
      maximumFractionDigits: 0
    }).format(num);
  };

  // --- Render Utilities ---
  if (loading) {
    return (
      <div className="flex h-screen w-screen items-center justify-center bg-slate-900 text-white">
        <div className="flex flex-col items-center gap-3">
          <div className="h-10 w-10 animate-spin rounded-full border-4 border-blue-500 border-t-transparent"></div>
          <span className="font-medium">Memuat Smart Campus System...</span>
        </div>
      </div>
    );
  }

  // --- LOGIN / LANDING VIEW ---
  if (route === "login") {
    return (
      <div className="min-h-screen bg-black text-white">
        <header className="mx-auto flex max-w-7xl items-center justify-between px-6 py-6 lg:px-10">
          <div className="flex items-center gap-3">
            <div className="flex h-10 w-10 items-center justify-center rounded-full border border-white/20 bg-white text-black">
              <Shield className="h-5 w-5" />
            </div>
            <span className="text-sm font-semibold tracking-[0.22em]">SMART CAMPUS</span>
          </div>
          <button
            onClick={() => setDarkMode(!darkMode)}
            className="rounded-full border border-white/20 px-4 py-2 text-xs font-medium text-white/80 hover:bg-white hover:text-black"
          >
            {darkMode ? "Light" : "Dark"}
          </button>
        </header>

        <main className="mx-auto grid max-w-7xl gap-10 px-6 pb-16 lg:grid-cols-[1fr_440px] lg:px-10">
          <Hero
            eyebrow="Platform akademik terpadu"
            prefix="Kampus digital yang"
            titles={["modern", "terintegrasi", "cepat", "rapi", "efisien"]}
            description="Smart Campus System menyatukan akademik, pembayaran UKT, absensi, pengumuman, dan parkir dalam satu pengalaman kampus yang rapi."
            secondaryAction="Lihat fitur"
            primaryAction="Masuk sekarang"
          />

          <div className="flex items-center">
            <div className="w-full rounded-3xl border border-white/10 bg-[#0a0a0a] p-8 shadow-[inset_0_1px_0_rgba(255,255,255,.08)]">
              <div className="mb-8">
                <p className="text-xs uppercase tracking-[0.22em] text-white/50">Login akademik</p>
                <h2 className="mt-3 text-3xl font-[330] tracking-wide text-white">Selamat Datang</h2>
                <p className="mt-2 text-sm text-white/55">Masuk menggunakan akun Smart Campus Anda.</p>
              </div>

              {notification && (
                <div className={`mb-5 rounded-3xl border p-4 text-sm flex items-center gap-2.5 ${
                  notification.type === "danger"
                    ? "bg-red-950/30 border-red-500/30 text-red-200"
                    : "bg-white/[.04] border-white/10 text-white/80"
                }`}>
                  <AlertTriangle className="h-4 w-4 shrink-0" />
                  <span>{notification.message}</span>
                </div>
              )}

              <form onSubmit={handleLogin} className="space-y-4">
                <div>
                  <label className="mb-2 block text-xs font-medium uppercase tracking-[0.18em] text-white/50">Username</label>
                  <input
                    type="text"
                    required
                    placeholder="Contoh: admin / dosen001 / mhs001"
                    value={formData.username || ""}
                    onChange={e => setFormData({ ...formData, username: e.target.value })}
                    className="h-12 w-full rounded-full border border-white/15 bg-black px-5 text-sm text-white outline-none transition focus:border-white focus:ring-2 focus:ring-white/20"
                  />
                </div>

                <div>
                  <label className="mb-2 block text-xs font-medium uppercase tracking-[0.18em] text-white/50">Password</label>
                  <input
                    type="password"
                    required
                    placeholder="Masukkan password"
                    value={formData.password || ""}
                    onChange={e => setFormData({ ...formData, password: e.target.value })}
                    className="h-12 w-full rounded-full border border-white/15 bg-black px-5 text-sm text-white outline-none transition focus:border-white focus:ring-2 focus:ring-white/20"
                  />
                </div>

                <Button type="submit" variant="aloe-pill" className="mt-2 w-full">
                  Masuk ke Sistem <ArrowRight className="ml-2 h-4 w-4" />
                </Button>
              </form>

              <div className="mt-6 rounded-3xl border border-white/10 bg-white/[.03] p-4 text-xs text-white/60 space-y-3">
                <div className="flex items-center gap-1.5 font-semibold text-white/80 mb-1">
                  <Info className="h-3.5 w-3.5 text-[#c1fbd4]" />
                  <span>Akun Demo Uji Coba:</span>
                </div>
                <div className="flex justify-between items-center">
                  <span>Admin: <code className="rounded-full bg-white/10 px-2 py-1 text-[#c1fbd4]">admin</code></span>
                  <span>Pass: <code className="rounded-full bg-white/10 px-2 py-1 text-[#c1fbd4]">admin123</code></span>
                </div>
                <div className="flex justify-between items-center">
                  <span>Dosen: <code className="rounded-full bg-white/10 px-2 py-1 text-[#c1fbd4]">dosen001</code></span>
                  <span>Pass: <code className="rounded-full bg-white/10 px-2 py-1 text-[#c1fbd4]">dosen123</code></span>
                </div>
                <div className="flex justify-between items-center">
                  <span>Mahasiswa: <code className="rounded-full bg-white/10 px-2 py-1 text-[#c1fbd4]">mhs001</code></span>
                  <span>Pass: <code className="rounded-full bg-white/10 px-2 py-1 text-[#c1fbd4]">mhs123</code></span>
                </div>
              </div>
            </div>
          </div>
        </main>
      </div>
    );
  }

  // --- CORE VIEW (SIDEBAR LAYOUT) ---
  const renderSidebarLinks = () => {
    if (user.role === "admin") {
      return (
        <div className="space-y-6">
          <div>
            <div className="px-3 text-xs font-semibold text-slate-400 dark:text-slate-600 uppercase tracking-widest mb-3">Menu Utama</div>
            <nav className="space-y-1">
              <button 
                onClick={() => { setRoute("admin-dashboard"); setSearchQuery(""); }} 
                className={`w-full flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all ${
                  route === "admin-dashboard" 
                    ? "bg-black text-white shadow-none" 
                    : "text-zinc-600 hover:bg-zinc-100 hover:text-black"
                }`}
              >
                <Users className="h-4.5 w-4.5" /> Dashboard
              </button>
            </nav>
          </div>

          <div>
            <div className="px-3 text-xs font-semibold text-slate-400 dark:text-slate-600 uppercase tracking-widest mb-3">Akademik</div>
            <nav className="space-y-1">
              <button 
                onClick={() => { setRoute("admin-mahasiswa"); setSearchQuery(""); }} 
                className={`w-full flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all ${
                  route === "admin-mahasiswa" 
                    ? "bg-black text-white shadow-none" 
                    : "text-zinc-600 hover:bg-zinc-100 hover:text-black"
                }`}
              >
                <Users className="h-4.5 w-4.5" /> Mahasiswa
              </button>
              <button 
                onClick={() => { setRoute("admin-dosen"); setSearchQuery(""); }} 
                className={`w-full flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all ${
                  route === "admin-dosen" 
                    ? "bg-black text-white shadow-none" 
                    : "text-zinc-600 hover:bg-zinc-100 hover:text-black"
                }`}
              >
                <User className="h-4.5 w-4.5" /> Data Dosen
              </button>
              <button 
                onClick={() => { setRoute("admin-jadwal"); setSearchQuery(""); }} 
                className={`w-full flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all ${
                  route === "admin-jadwal" 
                    ? "bg-black text-white shadow-none" 
                    : "text-zinc-600 hover:bg-zinc-100 hover:text-black"
                }`}
              >
                <Calendar className="h-4.5 w-4.5" /> Jadwal Kuliah
              </button>
              <button 
                onClick={() => { setRoute("admin-absensi"); setSearchQuery(""); }} 
                className={`w-full flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all ${
                  route === "admin-absensi" 
                    ? "bg-black text-white shadow-none" 
                    : "text-zinc-600 hover:bg-zinc-100 hover:text-black"
                }`}
              >
                <CheckSquare className="h-4.5 w-4.5" /> Absensi
              </button>
            </nav>
          </div>

          <div>
            <div className="px-3 text-xs font-semibold text-slate-400 dark:text-slate-600 uppercase tracking-widest mb-3">Layanan</div>
            <nav className="space-y-1">
              <button 
                onClick={() => { setRoute("admin-parkir"); setSearchQuery(""); }} 
                className={`w-full flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all ${
                  route === "admin-parkir" 
                    ? "bg-black text-white shadow-none" 
                    : "text-zinc-600 hover:bg-zinc-100 hover:text-black"
                }`}
              >
                <Car className="h-4.5 w-4.5" /> Parkir Terintegrasi
              </button>
              <button 
                onClick={() => { setRoute("admin-pembayaran"); setSearchQuery(""); }} 
                className={`w-full flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all ${
                  route === "admin-pembayaran" 
                    ? "bg-black text-white shadow-none" 
                    : "text-zinc-600 hover:bg-zinc-100 hover:text-black"
                }`}
              >
                <CreditCard className="h-4.5 w-4.5" /> Pembayaran UKT
              </button>
              <button 
                onClick={() => { setRoute("admin-pengumuman"); setSearchQuery(""); }} 
                className={`w-full flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all ${
                  route === "admin-pengumuman" 
                    ? "bg-black text-white shadow-none" 
                    : "text-zinc-600 hover:bg-zinc-100 hover:text-black"
                }`}
              >
                <Megaphone className="h-4.5 w-4.5" /> Pengumuman
              </button>
            </nav>
          </div>
        </div>
      );
    } else {
      // Mahasiswa Links
      return (
        <div>
          <div className="px-3 text-xs font-semibold text-slate-400 dark:text-slate-600 uppercase tracking-widest mb-3">Portal Mahasiswa</div>
          <nav className="space-y-1">
            <button 
              onClick={() => setRoute("mahasiswa-dashboard")} 
              className={`w-full flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all ${
                route === "mahasiswa-dashboard" 
                  ? "bg-black text-white shadow-none" 
                  : "text-zinc-600 hover:bg-zinc-100 hover:text-black"
              }`}
            >
              <Users className="h-4.5 w-4.5" /> Dashboard Anda
            </button>
          </nav>
        </div>
      );
    }
  };

  return (
    <div className="min-h-screen bg-[#fbfbf5] text-black">
      {/* Sidebar */}
      <aside className="fixed bottom-0 top-0 z-20 flex w-72 shrink-0 flex-col justify-between border-r border-[#e4e4e7] bg-white">
        <div>
          <div className="p-6 border-b border-slate-150 dark:border-slate-900 flex items-center gap-2.5">
            <div className="h-9 w-9 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center text-white">
              <Shield className="h-4.5 w-4.5" />
            </div>
            <div>
              <span className="font-extrabold text-sm tracking-tight text-slate-900 dark:text-white">Smart Campus</span>
              <span className="block text-[10px] font-bold text-slate-400 uppercase tracking-wider leading-none mt-0.5">{user.role} Panel</span>
            </div>
          </div>

          <div className="p-4">
            {renderSidebarLinks()}
          </div>
        </div>

        <div className="p-4 border-t border-slate-150 dark:border-slate-900 space-y-2">
          <div className="flex items-center gap-2.5 px-2 py-1.5">
            <div className="h-8 w-8 rounded-full bg-blue-600/15 flex items-center justify-center text-blue-600 font-bold text-xs uppercase">
              {user.nama.substring(0,1)}
            </div>
            <div className="min-w-0">
              <span className="block text-xs font-semibold text-slate-800 dark:text-slate-200 truncate leading-tight">{user.nama}</span>
              <span className="block text-[10px] text-slate-400 truncate mt-0.5">{user.role === 'admin' ? 'Administrator' : user.nim}</span>
            </div>
          </div>
          <button 
            onClick={handleLogout}
            className="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-950/15 hover:text-red-700 transition-all"
          >
            <LogOut className="h-4 w-4" /> Keluar dari Sistem
          </button>
        </div>
      </aside>

      {/* Main Container */}
      <div className="flex min-h-screen flex-1 flex-col pl-72">
        {/* Top Navbar */}
        <header className="sticky top-0 z-10 flex h-16 items-center justify-between border-b border-[#e4e4e7] bg-white/90 px-8 backdrop-blur">
          <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
            <Clock className="h-4 w-4 text-blue-500" />
            <span>{new Date().toLocaleDateString("id-ID", { weekday: "long", year: "numeric", month: "long", day: "numeric" })}</span>
          </div>

          <div className="flex items-center gap-4">
            <button 
              onClick={() => setDarkMode(!darkMode)}
              className="p-2 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800/50 transition-all text-slate-600 dark:text-slate-400"
            >
              {darkMode ? <Sun className="h-4 w-4 text-amber-500" /> : <Moon className="h-4 w-4 text-indigo-500" />}
            </button>
            <div className="h-8 w-px bg-slate-200 dark:bg-slate-800"></div>
            <div className="flex items-center gap-2.5">
              <span className="text-xs text-right">
                <span className="block font-semibold text-slate-700 dark:text-slate-300">Halo, {user.nama.split(" ")[0]}</span>
                <span className="block text-[10px] text-slate-400 mt-0.5">Sesi: {user.role}</span>
              </span>
            </div>
          </div>
        </header>

        {/* Content Body */}
        <main className="flex-grow p-8">
          {notification && (
            <div className={`mb-6 p-4 rounded-xl border text-sm flex items-center justify-between shadow-sm animate-fade-in ${
              notification.type === "success" 
                ? "bg-emerald-50 dark:bg-emerald-950/15 border-emerald-200 dark:border-emerald-900/30 text-emerald-700 dark:text-emerald-400" 
                : notification.type === "danger"
                ? "bg-red-50 dark:bg-red-950/15 border-red-200 dark:border-red-900/30 text-red-700 dark:text-red-400"
                : "bg-blue-50 dark:bg-blue-950/15 border-blue-200 dark:border-blue-900/30 text-blue-700 dark:text-blue-400"
            }`}>
              <div className="flex items-center gap-2.5 font-medium">
                {notification.type === "success" && <CheckCircle2 className="h-4.5 w-4.5" />}
                {notification.type === "danger" && <AlertTriangle className="h-4.5 w-4.5" />}
                {notification.type === "info" && <Info className="h-4.5 w-4.5" />}
                <span>{notification.message}</span>
              </div>
              <button onClick={() => setNotification(null)} className="hover:opacity-75"><X className="h-4 w-4" /></button>
            </div>
          )}

          {/* Router Content */}
          {/* ================= ADMIN DASHBOARD ================= */}
          {route === "admin-dashboard" && dashboardData && (
            <div className="space-y-8 animate-fade-in">
              <div>
                <h1 className="text-2xl font-extrabold tracking-tight">Dashboard Ringkasan</h1>
                <p className="text-slate-500 dark:text-slate-400 text-sm mt-1">Selamat datang kembali! Berikut adalah status dan data kampus hari ini.</p>
              </div>

              {/* Statistics Grid */}
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-5">
                <div className="bg-white text-black rounded-2xl p-5 border border-[#e4e4e7] shadow-[0_8px_8px_rgba(0,0,0,.06),0_2px_2px_rgba(0,0,0,.05)] flex flex-col justify-between h-36">
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-semibold tracking-wider uppercase opacity-80">Total Mahasiswa</span>
                    <Users className="h-5 w-5 opacity-90" />
                  </div>
                  <div>
                    <div className="text-3xl font-extrabold">{dashboardData.stats.total_mahasiswa}</div>
                    <span className="text-[10px] opacity-75 mt-1 block">Aktif di sistem</span>
                  </div>
                </div>

                <div className="bg-[#c1fbd4] text-black rounded-2xl p-5 border border-[#b4efc6] shadow-[0_8px_8px_rgba(0,0,0,.06),0_2px_2px_rgba(0,0,0,.05)] flex flex-col justify-between h-36">
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-semibold tracking-wider uppercase opacity-80">Total Dosen</span>
                    <User className="h-5 w-5 opacity-90" />
                  </div>
                  <div>
                    <div className="text-3xl font-extrabold">{dashboardData.stats.total_dosen}</div>
                    <span className="text-[10px] opacity-75 mt-1 block">Tenaga pengajar</span>
                  </div>
                </div>

                <div className="bg-white text-black rounded-2xl p-5 border border-[#e4e4e7] shadow-[0_8px_8px_rgba(0,0,0,.06),0_2px_2px_rgba(0,0,0,.05)] flex flex-col justify-between h-36">
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-semibold tracking-wider uppercase opacity-80">Absensi Hari Ini</span>
                    <CheckSquare className="h-5 w-5 opacity-90" />
                  </div>
                  <div>
                    <div className="text-3xl font-extrabold">{dashboardData.stats.total_absensi_hari_ini}</div>
                    <span className="text-[10px] opacity-75 mt-1 block">Catatan masuk hari ini</span>
                  </div>
                </div>

                <div className="bg-white text-black rounded-2xl p-5 border border-[#e4e4e7] shadow-[0_8px_8px_rgba(0,0,0,.06),0_2px_2px_rgba(0,0,0,.05)] flex flex-col justify-between h-36">
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-semibold tracking-wider uppercase opacity-80">Kendaraan Parkir</span>
                    <Car className="h-5 w-5 opacity-90" />
                  </div>
                  <div>
                    <div className="text-3xl font-extrabold">{dashboardData.stats.total_parkir}</div>
                    <span className="text-[10px] opacity-75 mt-1 block">Sedang berada di dalam</span>
                  </div>
                </div>

                <div className="bg-white text-black rounded-2xl p-5 border border-[#e4e4e7] shadow-[0_8px_8px_rgba(0,0,0,.06),0_2px_2px_rgba(0,0,0,.05)] flex flex-col justify-between h-36">
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-semibold tracking-wider uppercase opacity-80">Total UKT Lunas</span>
                    <CreditCard className="h-5 w-5 opacity-90" />
                  </div>
                  <div>
                    <div className="text-lg font-bold tracking-tight">{formatRupiah(dashboardData.stats.total_pembayaran_lunas)}</div>
                    <span className="text-[10px] opacity-75 mt-1.5 block">Akumulasi UKT lunas</span>
                  </div>
                </div>
              </div>

              {/* Two-column layout for Recent Info */}
              <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                {/* Recent Attendance */}
                <div className="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-6 shadow-sm">
                  <div className="flex items-center justify-between mb-5">
                    <h3 className="font-bold text-sm tracking-tight flex items-center gap-2">
                      <CheckSquare className="h-4.5 w-4.5 text-blue-500" />
                      Absensi Mahasiswa Terbaru
                    </h3>
                    <button onClick={() => setRoute("admin-absensi")} className="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">Lihat Semua</button>
                  </div>
                  <div className="overflow-x-auto">
                    <table className="w-full text-left border-collapse text-xs">
                      <thead>
                        <tr className="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                          <th className="py-2.5 font-bold">Mahasiswa</th>
                          <th className="py-2.5 font-bold">Mata Kuliah</th>
                          <th className="py-2.5 font-bold">Tanggal</th>
                          <th className="py-2.5 font-bold">Status</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-50 dark:divide-slate-800/40">
                        {dashboardData.absensi_terbaru.map((abs: any) => (
                          <tr key={abs.id}>
                            <td className="py-3">
                              <span className="font-semibold block text-slate-800 dark:text-slate-200">{abs.nama_mhs}</span>
                              <span className="text-[10px] text-slate-400 mt-0.5 block">{abs.nim}</span>
                            </td>
                            <td className="py-3 text-slate-600 dark:text-slate-400">{abs.mata_kuliah || "-"}</td>
                            <td className="py-3 text-slate-500">{new Date(abs.tanggal).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" })}</td>
                            <td className="py-3">
                              <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${
                                abs.status === "hadir" ? "bg-emerald-50 text-emerald-600 dark:bg-emerald-950/20" :
                                abs.status === "izin" ? "bg-amber-50 text-amber-600 dark:bg-amber-950/20" :
                                "bg-red-50 text-red-600 dark:bg-red-950/20"
                              }`}>{abs.status}</span>
                            </td>
                          </tr>
                        ))}
                        {dashboardData.absensi_terbaru.length === 0 && (
                          <tr><td colSpan={4} className="text-center py-6 text-slate-400">Tidak ada absensi hari ini</td></tr>
                        )}
                      </tbody>
                    </table>
                  </div>
                </div>

                {/* Announcements */}
                <div className="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-6 shadow-sm">
                  <div className="flex items-center justify-between mb-5">
                    <h3 className="font-bold text-sm tracking-tight flex items-center gap-2">
                      <Megaphone className="h-4.5 w-4.5 text-blue-500" />
                      Pengumuman Kampus
                    </h3>
                    <button onClick={() => setRoute("admin-pengumuman")} className="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">Kelola</button>
                  </div>
                  <div className="space-y-4.5">
                    {dashboardData.pengumuman_terbaru.map((peng: any) => {
                      const badgeColors: any = {
                        akademik: "bg-blue-50 text-blue-600 dark:bg-blue-950/20",
                        keuangan: "bg-emerald-50 text-emerald-600 dark:bg-emerald-950/20",
                        kegiatan: "bg-amber-50 text-amber-600 dark:bg-amber-950/20",
                        umum: "bg-slate-50 text-slate-600 dark:bg-slate-950/20"
                      };
                      return (
                        <div key={peng.id} className="flex gap-3.5 pb-3.5 border-b border-slate-100 dark:border-slate-800/40 last:border-0 last:pb-0">
                          <div className="h-10 w-10 shrink-0 bg-blue-550/10 dark:bg-slate-850 rounded-xl flex items-center justify-center text-blue-500">
                            <Megaphone className="h-4.5 w-4.5" />
                          </div>
                          <div className="min-w-0 flex-1">
                            <h4 className="font-bold text-xs text-slate-800 dark:text-slate-200 truncate leading-snug">{peng.judul}</h4>
                            <div className="flex items-center gap-2 text-[10px] text-slate-400 mt-1">
                              <span>{new Date(peng.tanggal).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" })}</span>
                              <span className={`px-2 py-0.5 rounded-md text-[9px] font-bold uppercase ${badgeColors[peng.kategori] || "bg-slate-100"}`}>{peng.kategori}</span>
                            </div>
                          </div>
                        </div>
                      );
                    })}
                    {dashboardData.pengumuman_terbaru.length === 0 && (
                      <p className="text-center py-6 text-xs text-slate-400">Belum ada pengumuman</p>
                    )}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* ================= ADMIN CRUD: MAHASISWA ================= */}
          {route === "admin-mahasiswa" && (
            <div className="space-y-6 animate-fade-in">
              <div className="flex justify-between items-start flex-wrap gap-4">
                <div>
                  <h1 className="text-2xl font-extrabold tracking-tight">Data Mahasiswa</h1>
                  <p className="text-slate-500 dark:text-slate-400 text-sm mt-1">Kelola data mahasiswa terdaftar beserta pembuatan akun login otomatis.</p>
                </div>
                <Button 
                  onClick={() => { setFormData({}); setModalOpen("add"); }}
                  className="bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs py-5.5 px-4 font-semibold shadow-md shadow-blue-500/15"
                >
                  <Plus className="mr-1.5 h-4 w-4" /> Tambah Mahasiswa
                </Button>
              </div>

              {/* Toolbar */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-4 flex gap-4 items-center">
                <div className="relative flex-grow">
                  <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                  <input 
                    type="text" 
                    placeholder="Cari berdasarkan nama, NIM, atau prodi..."
                    value={searchQuery}
                    onChange={e => { setSearchQuery(e.target.value); fetchStudents(e.target.value); }}
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                  />
                </div>
              </div>

              {/* Table Card */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl overflow-hidden shadow-sm">
                <div className="overflow-x-auto">
                  <table className="w-full text-left border-collapse text-xs">
                    <thead>
                      <tr className="bg-slate-50 dark:bg-slate-950/40 text-slate-500 border-b border-slate-200 dark:border-slate-800/80 font-bold uppercase tracking-wider text-[10px]">
                        <th className="py-3 px-5">NIM</th>
                        <th className="py-3 px-5">Nama Mahasiswa</th>
                        <th className="py-3 px-5">Email</th>
                        <th className="py-3 px-5">Program Studi</th>
                        <th className="py-3 px-5">Semester</th>
                        <th className="py-3 px-5 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800/40">
                      {students.map(mhs => (
                        <tr key={mhs.id} className="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                          <td className="py-3.5 px-5 font-semibold text-blue-600 dark:text-blue-400">
                            <span className="bg-blue-50 dark:bg-blue-950/25 px-2 py-0.5 rounded">{mhs.nim}</span>
                          </td>
                          <td className="py-3.5 px-5 font-semibold text-slate-800 dark:text-slate-250">{mhs.nama}</td>
                          <td className="py-3.5 px-5 text-slate-500">{mhs.email || "-"}</td>
                          <td className="py-3.5 px-5">
                            <span className="bg-indigo-50 text-indigo-600 dark:bg-indigo-950/20 px-2 py-0.5 rounded font-medium">{mhs.prodi}</span>
                          </td>
                          <td className="py-3.5 px-5"><span className="border border-slate-200 dark:border-slate-700 px-2 py-0.5 rounded bg-slate-50 dark:bg-slate-800/40">Sem. {mhs.semester}</span></td>
                          <td className="py-3.5 px-5 text-right space-x-1.5">
                            <button 
                              onClick={() => { setSelectedItem(mhs); setFormData(mhs); setModalOpen("edit"); }}
                              className="p-1.5 rounded-lg border border-amber-200 text-amber-600 dark:border-amber-900/30 hover:bg-amber-50 dark:hover:bg-amber-950/15"
                            >
                              <Pencil className="h-3.5 w-3.5" />
                            </button>
                            <button 
                              onClick={() => handleDelete("/mahasiswa.php", mhs.id, fetchStudents)}
                              className="p-1.5 rounded-lg border border-red-200 text-red-600 dark:border-red-900/30 hover:bg-red-50 dark:hover:bg-red-950/15"
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </button>
                          </td>
                        </tr>
                      ))}
                      {students.length === 0 && (
                        <tr><td colSpan={6} className="text-center py-10 text-slate-400">Data mahasiswa kosong atau tidak ditemukan</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* ================= ADMIN CRUD: DOSEN ================= */}
          {route === "admin-dosen" && (
            <div className="space-y-6 animate-fade-in">
              <div className="flex justify-between items-start flex-wrap gap-4">
                <div>
                  <h1 className="text-2xl font-extrabold tracking-tight">Data Dosen</h1>
                  <p className="text-slate-500 dark:text-slate-400 text-sm mt-1">Kelola data tenaga pengajar (dosen) beserta keahlian mata kuliah.</p>
                </div>
                <Button 
                  onClick={() => { setFormData({}); setModalOpen("add"); }}
                  className="bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs py-5.5 px-4 font-semibold shadow-md shadow-blue-500/15"
                >
                  <Plus className="mr-1.5 h-4 w-4" /> Tambah Dosen
                </Button>
              </div>

              {/* Toolbar */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-4 flex gap-4 items-center">
                <div className="relative flex-grow">
                  <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                  <input 
                    type="text" 
                    placeholder="Cari dosen berdasarkan nama, NIDN, atau prodi..."
                    value={searchQuery}
                    onChange={e => { setSearchQuery(e.target.value); fetchLecturers(e.target.value); }}
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                  />
                </div>
              </div>

              {/* Table Card */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl overflow-hidden shadow-sm">
                <div className="overflow-x-auto">
                  <table className="w-full text-left border-collapse text-xs">
                    <thead>
                      <tr className="bg-slate-50 dark:bg-slate-950/40 text-slate-500 border-b border-slate-200 dark:border-slate-800/80 font-bold uppercase tracking-wider text-[10px]">
                        <th className="py-3 px-5">NIDN</th>
                        <th className="py-3 px-5">Nama Lengkap</th>
                        <th className="py-3 px-5">Email</th>
                        <th className="py-3 px-5">Program Studi</th>
                        <th className="py-3 px-5">Spesialisasi Kuliah</th>
                        <th className="py-3 px-5 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800/40">
                      {lecturers.map(dos => (
                        <tr key={dos.id} className="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                          <td className="py-3.5 px-5 font-semibold text-blue-600 dark:text-blue-400">
                            <span className="bg-blue-50 dark:bg-blue-950/25 px-2 py-0.5 rounded">{dos.nidn}</span>
                          </td>
                          <td className="py-3.5 px-5 font-semibold text-slate-800 dark:text-slate-250">{dos.nama}</td>
                          <td className="py-3.5 px-5 text-slate-500">{dos.email || "-"}</td>
                          <td className="py-3.5 px-5">
                            <span className="bg-indigo-50 text-indigo-600 dark:bg-indigo-950/20 px-2 py-0.5 rounded font-medium">{dos.prodi}</span>
                          </td>
                          <td className="py-3.5 px-5 font-medium text-slate-700 dark:text-slate-350">{dos.mata_kuliah}</td>
                          <td className="py-3.5 px-5 text-right space-x-1.5">
                            <button 
                              onClick={() => { setSelectedItem(dos); setFormData(dos); setModalOpen("edit"); }}
                              className="p-1.5 rounded-lg border border-amber-200 text-amber-600 dark:border-amber-900/30 hover:bg-amber-50 dark:hover:bg-amber-950/15"
                            >
                              <Pencil className="h-3.5 w-3.5" />
                            </button>
                            <button 
                              onClick={() => handleDelete("/dosen.php", dos.id, fetchLecturers)}
                              className="p-1.5 rounded-lg border border-red-200 text-red-600 dark:border-red-900/30 hover:bg-red-50 dark:hover:bg-red-950/15"
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </button>
                          </td>
                        </tr>
                      ))}
                      {lecturers.length === 0 && (
                        <tr><td colSpan={6} className="text-center py-10 text-slate-400">Data dosen kosong atau tidak ditemukan</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* ================= ADMIN CRUD: JADWAL KULIAH ================= */}
          {route === "admin-jadwal" && (
            <div className="space-y-6 animate-fade-in">
              <div className="flex justify-between items-start flex-wrap gap-4">
                <div>
                  <h1 className="text-2xl font-extrabold tracking-tight">Jadwal Kuliah</h1>
                  <p className="text-slate-500 dark:text-slate-400 text-sm mt-1">Atur jadwal dan pemetaan ruang kelas perkuliahan.</p>
                </div>
                <Button 
                  onClick={() => { setFormData({}); setModalOpen("add"); }}
                  className="bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs py-5.5 px-4 font-semibold shadow-md shadow-blue-500/15"
                >
                  <Plus className="mr-1.5 h-4 w-4" /> Tambah Jadwal
                </Button>
              </div>

              {/* Toolbar */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-4 flex gap-4 items-center">
                <div className="relative flex-grow">
                  <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                  <input 
                    type="text" 
                    placeholder="Cari berdasarkan matakuliah, dosen, hari, prodi, atau ruangan..."
                    value={searchQuery}
                    onChange={e => { setSearchQuery(e.target.value); fetchSchedules(e.target.value); }}
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                  />
                </div>
              </div>

              {/* Table Card */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl overflow-hidden shadow-sm">
                <div className="overflow-x-auto">
                  <table className="w-full text-left border-collapse text-xs">
                    <thead>
                      <tr className="bg-slate-50 dark:bg-slate-950/40 text-slate-500 border-b border-slate-200 dark:border-slate-800/80 font-bold uppercase tracking-wider text-[10px]">
                        <th className="py-3 px-5">Mata Kuliah</th>
                        <th className="py-3 px-5">Dosen Pengampu</th>
                        <th className="py-3 px-5">Waktu / Hari</th>
                        <th className="py-3 px-5">Ruangan</th>
                        <th className="py-3 px-5">Prodi</th>
                        <th className="py-3 px-5 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800/40">
                      {schedules.map(jad => (
                        <tr key={jad.id} className="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                          <td className="py-3.5 px-5 font-bold text-slate-800 dark:text-slate-250">{jad.mata_kuliah}</td>
                          <td className="py-3.5 px-5 text-slate-600 dark:text-slate-400 font-medium">{jad.nama_dosen}</td>
                          <td className="py-3.5 px-5 font-semibold">
                            <span className="text-blue-600 dark:text-blue-400">{jad.hari}</span>
                            <span className="text-slate-400 ml-1.5 font-normal">({jad.jam_mulai} - {jad.jam_selesai})</span>
                          </td>
                          <td className="py-3.5 px-5"><span className="bg-emerald-50 text-emerald-600 dark:bg-emerald-950/20 px-2 py-0.5 rounded font-semibold uppercase">{jad.ruangan}</span></td>
                          <td className="py-3.5 px-5"><span className="bg-indigo-50 text-indigo-600 dark:bg-indigo-950/20 px-2 py-0.5 rounded font-medium">{jad.prodi}</span></td>
                          <td className="py-3.5 px-5 text-right space-x-1.5">
                            <button 
                              onClick={() => { setSelectedItem(jad); setFormData(jad); setModalOpen("edit"); }}
                              className="p-1.5 rounded-lg border border-amber-200 text-amber-600 dark:border-amber-900/30 hover:bg-amber-50 dark:hover:bg-amber-950/15"
                            >
                              <Pencil className="h-3.5 w-3.5" />
                            </button>
                            <button 
                              onClick={() => handleDelete("/jadwal.php", jad.id, fetchSchedules)}
                              className="p-1.5 rounded-lg border border-red-200 text-red-600 dark:border-red-900/30 hover:bg-red-50 dark:hover:bg-red-950/15"
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </button>
                          </td>
                        </tr>
                      ))}
                      {schedules.length === 0 && (
                        <tr><td colSpan={6} className="text-center py-10 text-slate-400">Jadwal kuliah belum terdaftar</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* ================= ADMIN CRUD: ABSENSI ================= */}
          {route === "admin-absensi" && (
            <div className="space-y-6 animate-fade-in">
              <div className="flex justify-between items-start flex-wrap gap-4">
                <div>
                  <h1 className="text-2xl font-extrabold tracking-tight">Presensi Kehadiran</h1>
                  <p className="text-slate-500 dark:text-slate-400 text-sm mt-1">Catat absensi, izin, dan alpa mahasiswa dalam kegiatan perkuliahan.</p>
                </div>
                <Button 
                  onClick={() => { setFormData({ tanggal: new Date().toISOString().split('T')[0] }); setModalOpen("add"); }}
                  className="bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs py-5.5 px-4 font-semibold shadow-md shadow-blue-500/15"
                >
                  <Plus className="mr-1.5 h-4 w-4" /> Catat Absensi
                </Button>
              </div>

              {/* Toolbar */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-4 flex gap-4 flex-wrap items-center">
                <div className="relative flex-grow min-w-[200px]">
                  <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                  <input 
                    type="text" 
                    placeholder="Cari absensi berdasarkan mahasiswa, NIM, matakuliah..."
                    value={searchQuery}
                    onChange={e => { setSearchQuery(e.target.value); fetchAttendance(e.target.value); }}
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                  />
                </div>
                <input 
                  type="date"
                  onChange={e => fetchAttendance(searchQuery, e.target.value)}
                  className="px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all text-slate-600 dark:text-white"
                />
              </div>

              {/* Table Card */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl overflow-hidden shadow-sm">
                <div className="overflow-x-auto">
                  <table className="w-full text-left border-collapse text-xs">
                    <thead>
                      <tr className="bg-slate-50 dark:bg-slate-950/40 text-slate-500 border-b border-slate-200 dark:border-slate-800/80 font-bold uppercase tracking-wider text-[10px]">
                        <th className="py-3 px-5">Mahasiswa</th>
                        <th className="py-3 px-5">Mata Kuliah / Waktu</th>
                        <th className="py-3 px-5">Tanggal</th>
                        <th className="py-3 px-5">Keterangan</th>
                        <th className="py-3 px-5">Status</th>
                        <th className="py-3 px-5 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800/40">
                      {attendance.map(abs => (
                        <tr key={abs.id} className="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                          <td className="py-3.5 px-5">
                            <span className="font-semibold block text-slate-800 dark:text-slate-200">{abs.nama_mhs}</span>
                            <span className="text-[10px] text-slate-400 mt-0.5 block">{abs.nim}</span>
                          </td>
                          <td className="py-3.5 px-5">
                            <span className="font-semibold block text-slate-700 dark:text-slate-300">{abs.mata_kuliah}</span>
                            <span className="text-[10px] text-slate-400 mt-0.5 block">{abs.waktu_kuliah}</span>
                          </td>
                          <td className="py-3.5 px-5 font-medium">{new Date(abs.tanggal).toLocaleDateString("id-ID", { day: "2-digit", month: "long", year: "numeric" })}</td>
                          <td className="py-3.5 px-5 text-slate-500 italic max-w-xs truncate">{abs.keterangan || "-"}</td>
                          <td className="py-3.5 px-5">
                            <span className={`px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide ${
                              abs.status === "hadir" ? "bg-emerald-50 text-emerald-600 dark:bg-emerald-950/20" :
                              abs.status === "izin" ? "bg-amber-50 text-amber-600 dark:bg-amber-950/20" :
                              "bg-red-50 text-red-600 dark:bg-red-950/20"
                            }`}>{abs.status}</span>
                          </td>
                          <td className="py-3.5 px-5 text-right space-x-1.5">
                            <button 
                              onClick={() => { setSelectedItem(abs); setFormData(abs); setModalOpen("edit"); }}
                              className="p-1.5 rounded-lg border border-amber-200 text-amber-600 dark:border-amber-900/30 hover:bg-amber-50 dark:hover:bg-amber-950/15"
                            >
                              <Pencil className="h-3.5 w-3.5" />
                            </button>
                            <button 
                              onClick={() => handleDelete("/absensi.php", abs.id, fetchAttendance)}
                              className="p-1.5 rounded-lg border border-red-200 text-red-600 dark:border-red-900/30 hover:bg-red-50 dark:hover:bg-red-950/15"
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </button>
                          </td>
                        </tr>
                      ))}
                      {attendance.length === 0 && (
                        <tr><td colSpan={6} className="text-center py-10 text-slate-400">Data kehadiran tidak ditemukan</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* ================= ADMIN CRUD: PARKIR ================= */}
          {route === "admin-parkir" && (
            <div className="space-y-6 animate-fade-in">
              <div className="flex justify-between items-start flex-wrap gap-4">
                <div>
                  <h1 className="text-2xl font-extrabold tracking-tight">Parkir Terintegrasi</h1>
                  <p className="text-slate-500 dark:text-slate-400 text-sm mt-1">Pantau kendaraan keluar/masuk area kampus secara langsung.</p>
                </div>
                <Button 
                  onClick={() => { setFormData({ jenis_kendaraan: "motor" }); setModalOpen("add"); }}
                  className="bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs py-5.5 px-4 font-semibold shadow-md shadow-blue-500/15"
                >
                  <Plus className="mr-1.5 h-4 w-4" /> Catat Kendaraan Masuk
                </Button>
              </div>

              {/* Toolbar */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-4 flex gap-4 flex-wrap items-center">
                <div className="relative flex-grow min-w-[200px]">
                  <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                  <input 
                    type="text" 
                    placeholder="Cari plat nomor atau nama pemilik..."
                    value={searchQuery}
                    onChange={e => { setSearchQuery(e.target.value); fetchParking(e.target.value); }}
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                  />
                </div>
                <select 
                  onChange={e => fetchParking(searchQuery, e.target.value)}
                  className="px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950/20 text-xs focus:outline-none text-slate-500 dark:text-white"
                >
                  <option value="">Semua Status</option>
                  <option value="masuk">Di Dalam Area (Masuk)</option>
                  <option value="keluar">Sudah Keluar</option>
                </select>
              </div>

              {/* Table Card */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl overflow-hidden shadow-sm">
                <div className="overflow-x-auto">
                  <table className="w-full text-left border-collapse text-xs">
                    <thead>
                      <tr className="bg-slate-50 dark:bg-slate-950/40 text-slate-500 border-b border-slate-200 dark:border-slate-800/80 font-bold uppercase tracking-wider text-[10px]">
                        <th className="py-3 px-5">Plat Nomor</th>
                        <th className="py-3 px-5">Nama Pemilik</th>
                        <th className="py-3 px-5">Jenis Kendaraan</th>
                        <th className="py-3 px-5">Jam Masuk</th>
                        <th className="py-3 px-5">Jam Keluar</th>
                        <th className="py-3 px-5">Status</th>
                        <th className="py-3 px-5 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800/40">
                      {parking.map(p => (
                        <tr key={p.id} className="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                          <td className="py-3.5 px-5 font-extrabold text-blue-600 dark:text-blue-400">
                            <span className="bg-blue-50 dark:bg-blue-950/25 px-2 py-0.5 rounded tracking-wider">{p.plat_nomor}</span>
                          </td>
                          <td className="py-3.5 px-5 font-semibold text-slate-800 dark:text-slate-200">{p.nama_pemilik}</td>
                          <td className="py-3.5 px-5 uppercase font-medium">{p.jenis_kendaraan}</td>
                          <td className="py-3.5 px-5 font-medium">{new Date(p.jam_masuk).toLocaleString("id-ID", { hour: "2-digit", minute: "2-digit", second: "2-digit", day: "2-digit", month: "short" })}</td>
                          <td className="py-3.5 px-5 font-medium text-slate-400">{p.jam_keluar ? new Date(p.jam_keluar).toLocaleString("id-ID", { hour: "2-digit", minute: "2-digit", second: "2-digit", day: "2-digit", month: "short" }) : "-"}</td>
                          <td className="py-3.5 px-5">
                            <span className={`px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase ${
                              p.status === "masuk" ? "bg-amber-50 text-amber-600 dark:bg-amber-950/20" : "bg-slate-100 text-slate-500"
                            }`}>{p.status === "masuk" ? "Aktif" : "Selesai"}</span>
                          </td>
                          <td className="py-3.5 px-5 text-right space-x-1.5">
                            {p.status === "masuk" && (
                              <button 
                                onClick={() => handleCheckoutVehicle(p.id)}
                                className="px-2.5 py-1 text-[10px] font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-950/15 border border-emerald-250 dark:border-emerald-900/30 rounded-lg hover:bg-emerald-100"
                              >
                                Tandai Keluar
                              </button>
                            )}
                            <button 
                              onClick={() => handleDelete("/parkir.php", p.id, fetchParking)}
                              className="p-1.5 rounded-lg border border-red-200 text-red-600 dark:border-red-900/30 hover:bg-red-50 dark:hover:bg-red-950/15"
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </button>
                          </td>
                        </tr>
                      ))}
                      {parking.length === 0 && (
                        <tr><td colSpan={7} className="text-center py-10 text-slate-400">Log kendaraan kosong</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* ================= ADMIN CRUD: PEMBAYARAN ================= */}
          {route === "admin-pembayaran" && (
            <div className="space-y-6 animate-fade-in">
              <div className="flex justify-between items-start flex-wrap gap-4">
                <div>
                  <h1 className="text-2xl font-extrabold tracking-tight">Pembayaran UKT</h1>
                  <p className="text-slate-500 dark:text-slate-400 text-sm mt-1">Kelola tagihan, invoice, dan status keuangan UKT mahasiswa.</p>
                </div>
                <Button 
                  onClick={() => { setFormData({ status: "belum_lunas", tanggal_tagihan: new Date().toISOString().split('T')[0] }); setModalOpen("add"); }}
                  className="bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs py-5.5 px-4 font-semibold shadow-md shadow-blue-500/15"
                >
                  <Plus className="mr-1.5 h-4 w-4" /> Tambah Tagihan UKT
                </Button>
              </div>

              {/* Toolbar */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-4 flex gap-4 flex-wrap items-center">
                <div className="relative flex-grow min-w-[200px]">
                  <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                  <input 
                    type="text" 
                    placeholder="Cari tagihan berdasarkan mahasiswa, NIM, prodi, atau jenis UKT..."
                    value={searchQuery}
                    onChange={e => { setSearchQuery(e.target.value); fetchBilling(e.target.value); }}
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                  />
                </div>
                <select 
                  onChange={e => fetchBilling(searchQuery, e.target.value)}
                  className="px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950/20 text-xs focus:outline-none text-slate-500 dark:text-white"
                >
                  <option value="">Semua Status</option>
                  <option value="lunas">Lunas</option>
                  <option value="belum_lunas">Belum Lunas</option>
                </select>
              </div>

              {/* Table Card */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl overflow-hidden shadow-sm">
                <div className="overflow-x-auto">
                  <table className="w-full text-left border-collapse text-xs">
                    <thead>
                      <tr className="bg-slate-50 dark:bg-slate-950/40 text-slate-500 border-b border-slate-200 dark:border-slate-800/80 font-bold uppercase tracking-wider text-[10px]">
                        <th className="py-3 px-5">Mahasiswa</th>
                        <th className="py-3 px-5">Jenis Tagihan</th>
                        <th className="py-3 px-5">Nominal UKT</th>
                        <th className="py-3 px-5">Tanggal Invoice</th>
                        <th className="py-3 px-5">Tanggal Bayar</th>
                        <th className="py-3 px-5">Status</th>
                        <th className="py-3 px-5 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800/40">
                      {billing.map(bill => (
                        <tr key={bill.id} className="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                          <td className="py-3.5 px-5">
                            <span className="font-semibold block text-slate-800 dark:text-slate-205">{bill.nama_mhs}</span>
                            <span className="text-[10px] text-slate-400 mt-0.5 block">{bill.nim} - {bill.prodi}</span>
                          </td>
                          <td className="py-3.5 px-5 font-semibold text-slate-700 dark:text-slate-300">{bill.jenis_pembayaran}</td>
                          <td className="py-3.5 px-5 font-bold text-slate-800 dark:text-slate-200">{formatRupiah(bill.jumlah)}</td>
                          <td className="py-3.5 px-5 font-medium">{new Date(bill.tanggal_tagihan).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" })}</td>
                          <td className="py-3.5 px-5 font-medium text-slate-400">{bill.tanggal_bayar ? new Date(bill.tanggal_bayar).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" }) : "-"}</td>
                          <td className="py-3.5 px-5">
                            <span className={`px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase ${
                              bill.status === "lunas" ? "bg-emerald-50 text-emerald-600 dark:bg-emerald-950/20" : "bg-red-50 text-red-600 dark:bg-red-950/20"
                            }`}>{bill.status === "lunas" ? "Lunas" : "Belum Bayar"}</span>
                          </td>
                          <td className="py-3.5 px-5 text-right space-x-1.5">
                            {bill.status === "belum_lunas" && (
                              <button 
                                onClick={() => handleQuickPay(bill.id)}
                                className="px-2.5 py-1 text-[10px] font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-950/15 border border-emerald-250 dark:border-emerald-900/30 rounded-lg hover:bg-emerald-100"
                              >
                                Bayar Lunas
                              </button>
                            )}
                            <button 
                              onClick={() => { setSelectedItem(bill); setFormData(bill); setModalOpen("edit"); }}
                              className="p-1.5 rounded-lg border border-amber-200 text-amber-600 dark:border-amber-900/30 hover:bg-amber-50 dark:hover:bg-amber-950/15"
                            >
                              <Pencil className="h-3.5 w-3.5" />
                            </button>
                            <button 
                              onClick={() => handleDelete("/pembayaran.php", bill.id, fetchBilling)}
                              className="p-1.5 rounded-lg border border-red-200 text-red-600 dark:border-red-900/30 hover:bg-red-50 dark:hover:bg-red-950/15"
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </button>
                          </td>
                        </tr>
                      ))}
                      {billing.length === 0 && (
                        <tr><td colSpan={7} className="text-center py-10 text-slate-400">Data tagihan kosong</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* ================= ADMIN CRUD: PENGUMUMAN ================= */}
          {route === "admin-pengumuman" && (
            <div className="space-y-6 animate-fade-in">
              <div className="flex justify-between items-start flex-wrap gap-4">
                <div>
                  <h1 className="text-2xl font-extrabold tracking-tight">Pengumuman Kampus</h1>
                  <p className="text-slate-500 dark:text-slate-400 text-sm mt-1">Publikasikan dan kelola info pengumuman akademik maupun kegiatan umum.</p>
                </div>
                <Button 
                  onClick={() => { setFormData({ kategori: "umum", tanggal: new Date().toISOString().split('T')[0] }); setModalOpen("add"); }}
                  className="bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs py-5.5 px-4 font-semibold shadow-md shadow-blue-500/15"
                >
                  <Plus className="mr-1.5 h-4 w-4" /> Publikasi Pengumuman
                </Button>
              </div>

              {/* Toolbar */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-4 flex gap-4 flex-wrap items-center">
                <div className="relative flex-grow min-w-[200px]">
                  <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                  <input 
                    type="text" 
                    placeholder="Cari judul atau isi pengumuman..."
                    value={searchQuery}
                    onChange={e => { setSearchQuery(e.target.value); fetchAnnouncements(e.target.value); }}
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                  />
                </div>
                <select 
                  onChange={e => fetchAnnouncements(searchQuery, e.target.value)}
                  className="px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950/20 text-xs focus:outline-none text-slate-500 dark:text-white"
                >
                  <option value="">Semua Kategori</option>
                  <option value="akademik">Akademik</option>
                  <option value="keuangan">Keuangan</option>
                  <option value="kegiatan">Kegiatan</option>
                  <option value="umum">Umum</option>
                </select>
              </div>

              {/* Table Card */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl overflow-hidden shadow-sm">
                <div className="overflow-x-auto">
                  <table className="w-full text-left border-collapse text-xs">
                    <thead>
                      <tr className="bg-slate-50 dark:bg-slate-950/40 text-slate-500 border-b border-slate-200 dark:border-slate-800/80 font-bold uppercase tracking-wider text-[10px]">
                        <th className="py-3 px-5">Kategori</th>
                        <th className="py-3 px-5">Judul Pengumuman</th>
                        <th className="py-3 px-5">Ringkasan Pengumuman</th>
                        <th className="py-3 px-5">Tanggal Rilis</th>
                        <th className="py-3 px-5 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800/40">
                      {announcements.map(peng => {
                        const badgeColors: any = {
                          akademik: "bg-blue-50 text-blue-600 dark:bg-blue-950/20",
                          keuangan: "bg-emerald-50 text-emerald-600 dark:bg-emerald-950/20",
                          kegiatan: "bg-amber-50 text-amber-600 dark:bg-amber-950/20",
                          umum: "bg-slate-50 text-slate-600 dark:bg-slate-950/20"
                        };
                        return (
                          <tr key={peng.id} className="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                            <td className="py-3.5 px-5">
                              <span className={`px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide ${badgeColors[peng.kategori] || "bg-slate-100"}`}>{peng.kategori}</span>
                            </td>
                            <td className="py-3.5 px-5 font-bold text-slate-800 dark:text-slate-250 max-w-xs truncate">{peng.judul}</td>
                            <td className="py-3.5 px-5 text-slate-500 max-w-sm truncate">{peng.isi}</td>
                            <td className="py-3.5 px-5 font-medium">{new Date(peng.tanggal).toLocaleDateString("id-ID", { day: "2-digit", month: "long", year: "numeric" })}</td>
                            <td className="py-3.5 px-5 text-right space-x-1.5">
                              <button 
                                onClick={() => { setSelectedItem(peng); setFormData(peng); setModalOpen("edit"); }}
                                className="p-1.5 rounded-lg border border-amber-200 text-amber-600 dark:border-amber-900/30 hover:bg-amber-50 dark:hover:bg-amber-950/15"
                              >
                                <Pencil className="h-3.5 w-3.5" />
                              </button>
                              <button 
                                onClick={() => handleDelete("/pengumuman.php", peng.id, fetchAnnouncements)}
                                className="p-1.5 rounded-lg border border-red-200 text-red-600 dark:border-red-900/30 hover:bg-red-50 dark:hover:bg-red-950/15"
                              >
                                <Trash2 className="h-3.5 w-3.5" />
                              </button>
                            </td>
                          </tr>
                        );
                      })}
                      {announcements.length === 0 && (
                        <tr><td colSpan={5} className="text-center py-10 text-slate-400">Belum ada pengumuman yang dipublikasikan</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* ================= MAHASISWA VIEW: PORTAL MAHASISWA ================= */}
          {route === "mahasiswa-dashboard" && (
            <div className="space-y-8 animate-fade-in">
              <div>
                <h1 className="text-2xl font-extrabold tracking-tight">Portal Akademik Mahasiswa</h1>
                <p className="text-slate-500 dark:text-slate-400 text-sm mt-1">Selamat datang kembali, <strong>{user.nama}</strong>! Berikut data studi Anda.</p>
              </div>

              {/* Student Info Card */}
              <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-6 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div className="space-y-1">
                  <span className="text-xs font-bold text-slate-400 uppercase tracking-wide">Identitas Studi</span>
                  <div className="text-lg font-bold text-slate-800 dark:text-white">{user.nama}</div>
                  <div className="flex gap-4 text-xs text-slate-500 mt-1">
                    <span>NIM: <code className="bg-slate-100 dark:bg-slate-950 px-1.5 py-0.5 rounded text-blue-600 font-semibold">{user.nim}</code></span>
                    <span>Prodi: <strong className="font-semibold text-slate-700 dark:text-slate-300">Teknik Informatika</strong></span>
                    <span>Status: <span className="text-emerald-600 font-semibold">Aktif</span></span>
                  </div>
                </div>
                <div className="flex gap-3">
                  <div className="bg-blue-50 dark:bg-blue-950/30 text-blue-600 px-4 py-2 rounded-2xl text-center shrink-0">
                    <span className="block text-[10px] font-bold uppercase opacity-75">Semester</span>
                    <span className="text-xl font-black">5</span>
                  </div>
                  <div className="bg-indigo-50 dark:bg-indigo-950/30 text-indigo-600 px-4 py-2 rounded-2xl text-center shrink-0">
                    <span className="block text-[10px] font-bold uppercase opacity-75">SKS Lulus</span>
                    <span className="text-xl font-black">94</span>
                  </div>
                </div>
              </div>

              {/* Schedule, Attendance, Payments & Announcements grid */}
              <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                {/* Schedule and Attendance */}
                <div className="lg:col-span-8 space-y-6">
                  {/* Class Schedule */}
                  <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-6 shadow-sm">
                    <h3 className="font-bold text-sm tracking-tight flex items-center gap-2 mb-4">
                      <Calendar className="h-4.5 w-4.5 text-blue-500" />
                      Jadwal Kuliah Anda Semester Ini
                    </h3>
                    <div className="overflow-x-auto">
                      <table className="w-full text-left border-collapse text-xs">
                        <thead>
                          <tr className="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                            <th className="py-2.5 font-bold">Mata Kuliah</th>
                            <th className="py-2.5 font-bold">Dosen</th>
                            <th className="py-2.5 font-bold">Hari / Waktu</th>
                            <th className="py-2.5 font-bold">Ruangan</th>
                          </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-50 dark:divide-slate-800/40">
                          {schedules.map(jad => (
                            <tr key={jad.id}>
                              <td className="py-3 font-bold text-slate-800 dark:text-slate-200">{jad.mata_kuliah}</td>
                              <td className="py-3 text-slate-500">{jad.nama_dosen}</td>
                              <td className="py-3 font-semibold text-blue-600 dark:text-blue-400">{jad.hari}, {jad.jam_mulai} - {jad.jam_selesai}</td>
                              <td className="py-3"><span className="bg-emerald-50 text-emerald-600 dark:bg-emerald-950/20 px-2 py-0.5 rounded font-semibold uppercase">{jad.ruangan}</span></td>
                            </tr>
                          ))}
                          {schedules.length === 0 && (
                            <tr><td colSpan={4} className="text-center py-6 text-slate-400">Jadwal kuliah prodi Anda kosong</td></tr>
                          )}
                        </tbody>
                      </table>
                    </div>
                  </div>

                  {/* Attendance History */}
                  <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-6 shadow-sm">
                    <h3 className="font-bold text-sm tracking-tight flex items-center gap-2 mb-4">
                      <CheckSquare className="h-4.5 w-4.5 text-blue-500" />
                      Riwayat Kehadiran Kuliah
                    </h3>
                    <div className="overflow-x-auto">
                      <table className="w-full text-left border-collapse text-xs">
                        <thead>
                          <tr className="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                            <th className="py-2.5 font-bold">Mata Kuliah</th>
                            <th className="py-2.5 font-bold">Tanggal</th>
                            <th className="py-2.5 font-bold">Keterangan</th>
                            <th className="py-2.5 font-bold">Status</th>
                          </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-50 dark:divide-slate-800/40">
                          {attendance.map(abs => (
                            <tr key={abs.id}>
                              <td className="py-3 font-bold text-slate-800 dark:text-slate-200">{abs.mata_kuliah}</td>
                              <td className="py-3 text-slate-500">{new Date(abs.tanggal).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" })}</td>
                              <td className="py-3 text-slate-400 italic">{abs.keterangan || "-"}</td>
                              <td className="py-3">
                                <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${
                                  abs.status === "hadir" ? "bg-emerald-50 text-emerald-600 dark:bg-emerald-950/20" :
                                  abs.status === "izin" ? "bg-amber-50 text-amber-600 dark:bg-amber-950/20" :
                                  "bg-red-50 text-red-600 dark:bg-red-950/20"
                                }`}>{abs.status}</span>
                              </td>
                            </tr>
                          ))}
                          {attendance.length === 0 && (
                            <tr><td colSpan={4} className="text-center py-6 text-slate-400">Belum ada riwayat kehadiran tercatat</td></tr>
                          )}
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>

                {/* Financial Status and Announcements */}
                <div className="lg:col-span-4 space-y-6">
                  {/* UKT Tuition Bill Card */}
                  <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-6 shadow-sm">
                    <h3 className="font-bold text-sm tracking-tight flex items-center gap-2 mb-4">
                      <CreditCard className="h-4.5 w-4.5 text-blue-500" />
                      Status Keuangan UKT
                    </h3>
                    <div className="space-y-4">
                      {billing.map(bill => (
                        <div key={bill.id} className="p-3.5 rounded-xl border border-slate-100 dark:border-slate-800/50 bg-slate-50/50 dark:bg-slate-950/20 space-y-2">
                          <div className="flex justify-between items-center text-xs">
                            <span className="font-bold text-slate-700 dark:text-slate-350">{bill.jenis_pembayaran}</span>
                            <span className={`px-2 py-0.5 rounded text-[9px] font-bold uppercase ${
                              bill.status === "lunas" ? "bg-emerald-50 text-emerald-600 dark:bg-emerald-950/25" : "bg-red-50 text-red-600 dark:bg-red-950/25"
                            }`}>{bill.status === "lunas" ? "Lunas" : "Belum Lunas"}</span>
                          </div>
                          <div className="flex justify-between items-end">
                            <div>
                              <span className="block text-[10px] text-slate-400">Tagihan:</span>
                              <span className="font-extrabold text-sm text-slate-800 dark:text-slate-150">{formatRupiah(bill.jumlah)}</span>
                            </div>
                            <span className="text-[10px] text-slate-400">Rilis: {new Date(bill.tanggal_tagihan).toLocaleDateString("id-ID", { day: "2-digit", month: "short" })}</span>
                          </div>
                        </div>
                      ))}
                      {billing.length === 0 && (
                        <p className="text-center text-xs text-slate-400 py-4">Tidak ada tagihan aktif</p>
                      )}
                    </div>
                  </div>

                  {/* Campus Announcements */}
                  <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-900 rounded-2xl p-6 shadow-sm">
                    <h3 className="font-bold text-sm tracking-tight flex items-center gap-2 mb-4">
                      <Megaphone className="h-4.5 w-4.5 text-blue-500" />
                      Pengumuman Kampus
                    </h3>
                    <div className="space-y-4">
                      {announcements.slice(0, 3).map(peng => {
                        const badgeColors: any = {
                          akademik: "bg-blue-50 text-blue-600 dark:bg-blue-950/20",
                          keuangan: "bg-emerald-50 text-emerald-600 dark:bg-emerald-950/20",
                          kegiatan: "bg-amber-50 text-amber-600 dark:bg-amber-950/20",
                          umum: "bg-slate-50 text-slate-600 dark:bg-slate-950/20"
                        };
                        return (
                          <div key={peng.id} className="pb-3 border-b border-slate-100 dark:border-slate-800 last:border-0 last:pb-0 space-y-1">
                            <span className={`px-2 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider ${badgeColors[peng.kategori] || "bg-slate-100"}`}>{peng.kategori}</span>
                            <h4 className="font-bold text-xs text-slate-800 dark:text-slate-200 leading-snug">{peng.judul}</h4>
                            <p className="text-[11px] text-slate-400 line-clamp-2 mt-1">{peng.isi}</p>
                            <span className="block text-[9px] text-slate-400 mt-1">{new Date(peng.tanggal).toLocaleDateString("id-ID", { day: "2-digit", month: "long" })}</span>
                          </div>
                        );
                      })}
                      {announcements.length === 0 && (
                        <p className="text-center text-xs text-slate-400 py-4">Belum ada pengumuman</p>
                      )}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          )}
        </main>
      </div>

      {/* ================= MODAL: ADD / EDIT DIALOGS ================= */}
      {modalOpen && (
        <div className="fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-sm flex items-center justify-center p-4">
          <div className="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-3xl w-full max-w-md overflow-hidden shadow-2xl animate-scale-in">
            {/* Header */}
            <div className="px-6 py-5 border-b border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
              <h3 className="font-extrabold text-sm tracking-tight text-slate-900 dark:text-white flex items-center gap-2">
                <PlusCircle className={`h-5 w-5 ${modalOpen === "edit" ? "text-amber-500" : "text-blue-500"}`} />
                {modalOpen === "edit" ? "Edit Data" : "Tambah Data"}
              </h3>
              <button 
                onClick={() => { setModalOpen(null); setSelectedItem(null); setFormData({}); }}
                className="p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-all"
              >
                <X className="h-4 w-4" />
              </button>
            </div>

            {/* Form Fields according to Route */}
            <form onSubmit={(e) => {
              e.preventDefault();
              if (route === "admin-mahasiswa") {
                modalOpen === "edit" ? handleUpdate("/mahasiswa.php", fetchStudents) : handleCreate("/mahasiswa.php", fetchStudents);
              } else if (route === "admin-dosen") {
                modalOpen === "edit" ? handleUpdate("/dosen.php", fetchLecturers) : handleCreate("/dosen.php", fetchLecturers);
              } else if (route === "admin-jadwal") {
                modalOpen === "edit" ? handleUpdate("/jadwal.php", fetchSchedules) : handleCreate("/jadwal.php", fetchSchedules);
              } else if (route === "admin-absensi") {
                modalOpen === "edit" ? handleUpdate("/absensi.php", fetchAttendance) : handleCreate("/absensi.php", fetchAttendance);
              } else if (route === "admin-parkir") {
                modalOpen === "edit" ? handleUpdate("/parkir.php", fetchParking) : handleCreate("/parkir.php", fetchParking);
              } else if (route === "admin-pembayaran") {
                modalOpen === "edit" ? handleUpdate("/pembayaran.php", fetchBilling) : handleCreate("/pembayaran.php", fetchBilling);
              } else if (route === "admin-pengumuman") {
                modalOpen === "edit" ? handleUpdate("/pengumuman.php", fetchAnnouncements) : handleCreate("/pengumuman.php", fetchAnnouncements);
              }
            }} className="p-6 space-y-4">
              
              {/* --- MAHASISWA FIELDS --- */}
              {route === "admin-mahasiswa" && (
                <>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">NIM *</label>
                    <input 
                      type="text" required placeholder="Contoh: 2021001"
                      value={formData.nim || ""}
                      onChange={e => setFormData({ ...formData, nim: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Nama Lengkap *</label>
                    <input 
                      type="text" required placeholder="Nama lengkap mahasiswa"
                      value={formData.nama || ""}
                      onChange={e => setFormData({ ...formData, nama: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Email</label>
                    <input 
                      type="email" placeholder="student@student.ac.id"
                      value={formData.email || ""}
                      onChange={e => setFormData({ ...formData, email: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Program Studi *</label>
                      <select 
                        required
                        value={formData.prodi || ""}
                        onChange={e => setFormData({ ...formData, prodi: e.target.value })}
                        className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                      >
                        <option value="">-- Pilih --</option>
                        <option value="Teknik Informatika">Teknik Informatika</option>
                        <option value="Sistem Informasi">Sistem Informasi</option>
                        <option value="Manajemen Informatika">Manajemen Informatika</option>
                        <option value="Komputerisasi Akuntansi">Komputerisasi Akuntansi</option>
                      </select>
                    </div>
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Semester</label>
                      <select 
                        value={formData.semester || 1}
                        onChange={e => setFormData({ ...formData, semester: parseInt(e.target.value) })}
                        className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                      >
                        {[1,2,3,4,5,6,7,8].map(s => <option key={s} value={s}>{s}</option>)}
                      </select>
                    </div>
                  </div>
                </>
              )}

              {/* --- DOSEN FIELDS --- */}
              {route === "admin-dosen" && (
                <>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">NIDN *</label>
                    <input 
                      type="text" required placeholder="Contoh: 0012345601"
                      value={formData.nidn || ""}
                      onChange={e => setFormData({ ...formData, nidn: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Nama Lengkap *</label>
                    <input 
                      type="text" required placeholder="Nama lengkap dosen"
                      value={formData.nama || ""}
                      onChange={e => setFormData({ ...formData, nama: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Email</label>
                    <input 
                      type="email" placeholder="dosen@dosen.ac.id"
                      value={formData.email || ""}
                      onChange={e => setFormData({ ...formData, email: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Program Studi *</label>
                    <select 
                      required
                      value={formData.prodi || ""}
                      onChange={e => setFormData({ ...formData, prodi: e.target.value })}
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                    >
                      <option value="">-- Pilih --</option>
                      <option value="Teknik Informatika">Teknik Informatika</option>
                      <option value="Sistem Informasi">Sistem Informasi</option>
                      <option value="Manajemen Informatika">Manajemen Informatika</option>
                      <option value="Komputerisasi Akuntansi">Komputerisasi Akuntansi</option>
                    </select>
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Spesialisasi Mata Kuliah *</label>
                    <input 
                      type="text" required placeholder="Contoh: Pemrograman Web"
                      value={formData.mata_kuliah || ""}
                      onChange={e => setFormData({ ...formData, mata_kuliah: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                </>
              )}

              {/* --- JADWAL FIELDS --- */}
              {route === "admin-jadwal" && (
                <>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Mata Kuliah *</label>
                    <input 
                      type="text" required placeholder="Contoh: Pemrograman Web"
                      value={formData.mata_kuliah || ""}
                      onChange={e => setFormData({ ...formData, mata_kuliah: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Dosen Pengampu</label>
                    <select 
                      value={formData.dosen_id || ""}
                      onChange={e => setFormData({ ...formData, dosen_id: e.target.value })}
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                    >
                      <option value="">-- Pilih Dosen --</option>
                      {lecturers.map(dos => <option key={dos.id} value={dos.id}>{dos.nama}</option>)}
                    </select>
                  </div>
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Hari *</label>
                      <select 
                        required
                        value={formData.hari || ""}
                        onChange={e => setFormData({ ...formData, hari: e.target.value })}
                        className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                      >
                        <option value="">-- Hari --</option>
                        {["Senin","Selasa","Rabu","Kamis","Jumat","Sabtu"].map(h => <option key={h} value={h}>{h}</option>)}
                      </select>
                    </div>
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Ruangan *</label>
                      <input 
                        type="text" required placeholder="Lab 102"
                        value={formData.ruangan || ""}
                        onChange={e => setFormData({ ...formData, ruangan: e.target.value })}
                        className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                      />
                    </div>
                  </div>
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Jam Mulai *</label>
                      <input 
                        type="time" required
                        value={formData.jam_mulai || ""}
                        onChange={e => setFormData({ ...formData, jam_mulai: e.target.value })}
                        className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none dark:text-white"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Jam Selesai *</label>
                      <input 
                        type="time" required
                        value={formData.jam_selesai || ""}
                        onChange={e => setFormData({ ...formData, jam_selesai: e.target.value })}
                        className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none dark:text-white"
                      />
                    </div>
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Program Studi *</label>
                    <select 
                      required
                      value={formData.prodi || ""}
                      onChange={e => setFormData({ ...formData, prodi: e.target.value })}
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                    >
                      <option value="">-- Pilih --</option>
                      <option value="Teknik Informatika">Teknik Informatika</option>
                      <option value="Sistem Informasi">Sistem Informasi</option>
                      <option value="Manajemen Informatika">Manajemen Informatika</option>
                      <option value="Komputerisasi Akuntansi">Komputerisasi Akuntansi</option>
                    </select>
                  </div>
                </>
              )}

              {/* --- ABSENSI FIELDS --- */}
              {route === "admin-absensi" && (
                <>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Mahasiswa *</label>
                    <select 
                      required
                      value={formData.mahasiswa_id || ""}
                      onChange={e => setFormData({ ...formData, mahasiswa_id: parseInt(e.target.value) })}
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                    >
                      <option value="">-- Pilih Mahasiswa --</option>
                      {students.map(m => <option key={m.id} value={m.id}>{m.nim} - {m.nama}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Mata Kuliah / Jadwal</label>
                    <select 
                      value={formData.jadwal_id || ""}
                      onChange={e => setFormData({ ...formData, jadwal_id: e.target.value })}
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                    >
                      <option value="">-- Tanpa Jadwal Kuliah --</option>
                      {schedules.map(s => <option key={s.id} value={s.id}>{s.prodi} - {s.mata_kuliah} ({s.hari})</option>)}
                    </select>
                  </div>
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal *</label>
                      <input 
                        type="date" required
                        value={formData.tanggal || ""}
                        onChange={e => setFormData({ ...formData, tanggal: e.target.value })}
                        className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none dark:text-white"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Status Kehadiran *</label>
                      <select 
                        required
                        value={formData.status || "hadir"}
                        onChange={e => setFormData({ ...formData, status: e.target.value })}
                        className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                      >
                        <option value="hadir">Hadir</option>
                        <option value="izin">Izin</option>
                        <option value="alpa">Alpa</option>
                      </select>
                    </div>
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Keterangan Tambahan</label>
                    <input 
                      type="text" placeholder="Izin sakit / dispensasi kegiatan"
                      value={formData.keterangan || ""}
                      onChange={e => setFormData({ ...formData, keterangan: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                </>
              )}

              {/* --- PARKIR FIELDS --- */}
              {route === "admin-parkir" && (
                <>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Plat Nomor *</label>
                    <input 
                      type="text" required placeholder="Contoh: B 1234 CD"
                      value={formData.plat_nomor || ""}
                      onChange={e => setFormData({ ...formData, plat_nomor: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Nama Pemilik</label>
                    <input 
                      type="text" placeholder="Nama pemilik kendaraan"
                      value={formData.nama_pemilik || ""}
                      onChange={e => setFormData({ ...formData, nama_pemilik: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Jenis Kendaraan</label>
                    <select 
                      value={formData.jenis_kendaraan || "motor"}
                      onChange={e => setFormData({ ...formData, jenis_kendaraan: e.target.value })}
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                    >
                      <option value="motor">Sepeda Motor</option>
                      <option value="mobil">Mobil</option>
                    </select>
                  </div>
                </>
              )}

              {/* --- PEMBAYARAN FIELDS --- */}
              {route === "admin-pembayaran" && (
                <>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Mahasiswa *</label>
                    <select 
                      required
                      value={formData.mahasiswa_id || ""}
                      onChange={e => setFormData({ ...formData, mahasiswa_id: parseInt(e.target.value) })}
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                    >
                      <option value="">-- Pilih Mahasiswa --</option>
                      {students.map(m => <option key={m.id} value={m.id}>{m.nim} - {m.nama}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Jenis Pembayaran / Tagihan *</label>
                    <input 
                      type="text" required placeholder="Contoh: UKT Semester 5 / Biaya Praktikum"
                      value={formData.jenis_pembayaran || ""}
                      onChange={e => setFormData({ ...formData, jenis_pembayaran: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Jumlah Nominal (Rupiah) *</label>
                    <input 
                      type="number" required placeholder="Jumlah tagihan, contoh: 4500000"
                      value={formData.jumlah || ""}
                      onChange={e => setFormData({ ...formData, jumlah: parseFloat(e.target.value) })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal Tagihan *</label>
                      <input 
                        type="date" required
                        value={formData.tanggal_tagihan || ""}
                        onChange={e => setFormData({ ...formData, tanggal_tagihan: e.target.value })}
                        className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none dark:text-white"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal Bayar (Opsional)</label>
                      <input 
                        type="date"
                        value={formData.tanggal_bayar || ""}
                        onChange={e => setFormData({ ...formData, tanggal_bayar: e.target.value })}
                        className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none dark:text-white"
                      />
                    </div>
                  </div>
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Status Pembayaran</label>
                      <select 
                        value={formData.status || "belum_lunas"}
                        onChange={e => setFormData({ ...formData, status: e.target.value })}
                        className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                      >
                        <option value="belum_lunas">Belum Lunas</option>
                        <option value="lunas">Lunas</option>
                      </select>
                    </div>
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Keterangan</label>
                      <input 
                        type="text" placeholder="Catatan opsional"
                        value={formData.keterangan || ""}
                        onChange={e => setFormData({ ...formData, keterangan: e.target.value })}
                        className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none dark:text-white"
                      />
                    </div>
                  </div>
                </>
              )}

              {/* --- PENGUMUMAN FIELDS --- */}
              {route === "admin-pengumuman" && (
                <>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Judul Pengumuman *</label>
                    <input 
                      type="text" required placeholder="Judul pengumuman akademik / kegiatan"
                      value={formData.judul || ""}
                      onChange={e => setFormData({ ...formData, judul: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    />
                  </div>
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Kategori *</label>
                      <select 
                        required
                        value={formData.kategori || "umum"}
                        onChange={e => setFormData({ ...formData, kategori: e.target.value })}
                        className="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs focus:outline-none dark:text-white"
                      >
                        <option value="umum">Umum</option>
                        <option value="akademik">Akademik</option>
                        <option value="keuangan">Keuangan</option>
                        <option value="kegiatan">Kegiatan</option>
                      </select>
                    </div>
                    <div>
                      <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal *</label>
                      <input 
                        type="date" required
                        value={formData.tanggal || ""}
                        onChange={e => setFormData({ ...formData, tanggal: e.target.value })}
                        className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none dark:text-white"
                      />
                    </div>
                  </div>
                  <div>
                    <label className="block text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Isi Pengumuman *</label>
                    <textarea 
                      required rows={4} placeholder="Tuliskan isi detail dari pengumuman di sini..."
                      value={formData.isi || ""}
                      onChange={e => setFormData({ ...formData, isi: e.target.value })}
                      className="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-950/20 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all dark:text-white"
                    ></textarea>
                  </div>
                </>
              )}

              {/* Action Buttons */}
              <div className="flex justify-end gap-3 mt-6 border-t border-slate-100 dark:border-slate-800 pt-4">
                <button 
                  type="button" 
                  onClick={() => { setModalOpen(null); setSelectedItem(null); setFormData({}); }}
                  className="px-4 py-2 rounded-xl text-xs font-bold bg-slate-50 dark:bg-slate-850 hover:bg-slate-100 hover:text-slate-700 text-slate-500 transition-all"
                >
                  Batal
                </button>
                <Button 
                  type="submit" 
                  className={`px-5 py-2.5 rounded-xl text-xs font-bold text-white shadow-md transition-all ${
                    modalOpen === "edit" ? "bg-amber-500 hover:bg-amber-600 shadow-amber-500/15" : "bg-blue-600 hover:bg-blue-700 shadow-blue-500/15"
                  }`}
                >
                  {modalOpen === "edit" ? "Update Data" : "Simpan Data"}
                </Button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
