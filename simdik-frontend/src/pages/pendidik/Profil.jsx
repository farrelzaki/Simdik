import { useState, useEffect, useRef } from 'react'
import { Camera, Trash2, GraduationCap, Clock, CheckCircle, XCircle, Send, X, ChevronRight, AlertCircle, ImageIcon, Plus, Pencil } from 'lucide-react'
import { useNavigate } from 'react-router-dom'
import api from '../../lib/axios'
import { previewFile } from '../../lib/fileHelper'

const FIELD_LABELS = {
  nama: 'Nama Lengkap',
  no_hp: 'No. HP',
  alamat: 'Alamat',
  pendidikan_terakhir: 'Pendidikan Terakhir',
  jabatan: 'Jabatan',
  unit_kerja: 'Unit Kerja',
  tempat_lahir: 'Tempat Lahir',
  tanggal_lahir: 'Tanggal Lahir',
  jenis_kelamin: 'Jenis Kelamin',
  bidang_ajar: 'Bidang Ajar',
}

const STATUS_BADGE = {
  pending: { cls: 'bg-amber-100 text-amber-700', label: 'Menunggu Review', Icon: Clock },
  disetujui: { cls: 'bg-emerald-100 text-emerald-700', label: 'Disetujui', Icon: CheckCircle },
  ditolak: { cls: 'bg-red-100 text-red-600', label: 'Ditolak', Icon: XCircle },
}


// Preview thumbnail foto dari riwayat perubahan (butuh auth → via blob)
function FotoPerubahanPreview({ path, status }) {
  const [src, setSrc] = useState(null)
  useEffect(() => {
    if (path) previewFile(path, setSrc)
  }, [path])

  if (!src) return (
    <div className="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center flex-shrink-0">
      <ImageIcon size={14} className="text-gray-300" />
    </div>
  )
  return (
    <div className="relative w-10 h-10 rounded-lg overflow-hidden flex-shrink-0 border border-gray-200">
      <img src={src} alt="foto baru" className="w-full h-full object-cover" />
      {status === 'disetujui' && (
        <div className="absolute inset-0 bg-emerald-500/20 flex items-center justify-center">
          <CheckCircle size={12} className="text-emerald-600" />
        </div>
      )}
    </div>
  )
}

export default function PendidikProfil() {
  const navigate = useNavigate()

  const [profil, setProfil] = useState(null)
  const [perubahan, setPerubahan] = useState([])
  const [loading, setLoading] = useState(true)
  const [showForm, setShowForm] = useState(false)
  const [saving, setSaving] = useState(false)
  const [success, setSuccess] = useState('')
  const [error, setError] = useState('')

  // ─── State riwayat pendidikan ────────────────────────────────────────────────
  const [riwayat, setRiwayat] = useState([])
  const [showRiwayatForm, setShowRiwayatForm] = useState(false)
  const [editRiwayat, setEditRiwayat] = useState(null)
  const [riwayatForm, setRiwayatForm] = useState({ institusi: '', jenjang: '', jurusan: '', tahun_lulus: '' })
  const [savingRiwayat, setSavingRiwayat] = useState(false)
  const JENJANG_OPT = ['SD', 'SMP', 'SMA', 'D3', 'D4', 'S1', 'S2', 'S3']

  // ─── State foto (hanya dipakai saat mode edit) ───────────────────────────────
  // fotoBaru = { file: File, preview: string (base64/dataURL) } | null
  const [fotoBaru, setFotoBaru] = useState(null)
  const [showFotoModal, setShowFotoModal] = useState(false)
  const fotoInputRef = useRef()

  // ─── Form state ──────────────────────────────────────────────────────────────
  const [form, setForm] = useState({
    nama: '', no_hp: '', alamat: '', pendidikan_terakhir: '',
    jabatan: '', unit_kerja: '', tempat_lahir: '',
    tanggal_lahir: '', jenis_kelamin: '', bidang_ajar: '',
  })

  const fetchData = async () => {
    try {
      const [profilRes, perubahanRes, riwayatRes] = await Promise.all([
        api.get('/pendidik/profil'),
        api.get('/pendidik/perubahan'),
        api.get('/pendidik/riwayat-pendidikan'),
      ])
      const p = profilRes.data.data
      setProfil(p)
      setPerubahan(perubahanRes.data.data?.filter(x => x.tipe === 'profil') || [])
      setRiwayat(riwayatRes.data.data || [])
      setForm({
        nama: p?.nama || '',
        no_hp: p?.no_hp || '',
        alamat: p?.alamat || '',
        pendidikan_terakhir: p?.pendidikan_terakhir || '',
        jabatan: p?.jabatan || '',
        unit_kerja: p?.unit_kerja || '',
        tempat_lahir: p?.tempat_lahir || '',
        tanggal_lahir: p?.tanggal_lahir
          ? new Date(p.tanggal_lahir).toISOString().split('T')[0]
          : '',
        jenis_kelamin: p?.jenis_kelamin || '',
        bidang_ajar: p?.bidang_ajar || '',
      })
    } catch (e) {
      console.error('Gagal fetch profil:', e)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { fetchData() }, [])

  const set = (k, v) => setForm(f => ({ ...f, [k]: v }))
  const hasPending = perubahan.some(p => p.status === 'pending')

  // ─── Pilih foto baru (hanya preview lokal, belum upload) ─────────────────────
  const handlePilihFoto = (e) => {
    const file = e.target.files[0]
    if (!file) return
    if (!file.type.startsWith('image/')) { setError('File harus berupa gambar'); return }
    if (file.size > 5 * 1024 * 1024) { setError('Maksimal 5MB'); return }
    const reader = new FileReader()
    reader.onload = (ev) => {
      setFotoBaru({ file, preview: ev.target.result })
      setShowFotoModal(false)
    }
    reader.readAsDataURL(file)
    if (fotoInputRef.current) fotoInputRef.current.value = ''
  }

  const handleHapusFotoBaru = () => {
    setFotoBaru(null)
    setShowFotoModal(false)
  }

  // ─── Submit perubahan profil (termasuk foto jika ada) ────────────────────────
  const handleAjukan = async (e) => {
    e.preventDefault()
    if (hasPending) return
    setSaving(true)
    setError('')
    setSuccess('')
    try {
      // Hitung field teks yang berubah
      const data_baru = {}
      const data_lama = {}
      Object.keys(FIELD_LABELS).forEach(k => {
        const lama = profil?.[k]
          ? (k === 'tanggal_lahir' ? new Date(profil[k]).toISOString().split('T')[0] : String(profil[k]))
          : ''
        const baru = form[k] || ''
        if (baru !== lama) {
          data_baru[k] = baru
          data_lama[k] = lama
        }
      })

      const adaPerubahanTeks = Object.keys(data_baru).length > 0
      const adaFotoBaru = !!fotoBaru

      if (!adaPerubahanTeks && !adaFotoBaru) {
        setError('Tidak ada perubahan yang diajukan.')
        setSaving(false)
        return
      }

      if (adaFotoBaru) {
        // Kirim dengan FormData agar foto bisa ikut dikirim sebagai file
        const fd = new FormData()
        fd.append('foto_profil', fotoBaru.file)
        // Kirim data teks sebagai JSON string dalam FormData
        fd.append('data_baru', JSON.stringify(data_baru))
        fd.append('data_lama', JSON.stringify(data_lama))
        await api.post('/pendidik/perubahan/profil', fd, {
          headers: { 'Content-Type': 'multipart/form-data' },
        })
      } else {
        // Tidak ada foto, kirim JSON biasa
        await api.post('/pendidik/perubahan/profil', { data_baru, data_lama })
      }

      setSuccess('Request perubahan berhasil diajukan, menunggu verifikasi admin.')
      setShowForm(false)
      setFotoBaru(null)
      fetchData()
    } catch (err) {
      const msg = err.response?.data?.message || err.response?.data?.error || 'Gagal mengajukan perubahan'
      setError(msg)
      console.error('Error submit profil:', err.response?.data)
    } finally {
      setSaving(false)
    }
  }

  const cancelEdit = () => {
    setShowForm(false)
    setFotoBaru(null)
    setShowFotoModal(false)
    setError('')
    fetchData()
  }

  // ─── Riwayat Pendidikan CRUD ─────────────────────────────────────────────────
  const bukaFormRiwayat = (item = null) => {
    setEditRiwayat(item)
    setRiwayatForm(item
      ? { institusi: item.institusi, jenjang: item.jenjang, jurusan: item.jurusan || '', tahun_lulus: item.tahun_lulus || '' }
      : { institusi: '', jenjang: '', jurusan: '', tahun_lulus: '' }
    )
    setShowRiwayatForm(true)
  }

  const handleSimpanRiwayat = async (e) => {
    e.preventDefault()
    if (!riwayatForm.institusi || !riwayatForm.jenjang) return
    setSavingRiwayat(true)
    try {
      if (editRiwayat) {
        await api.put(`/pendidik/riwayat-pendidikan/${editRiwayat.id_riwayat}`, riwayatForm)
      } else {
        await api.post('/pendidik/riwayat-pendidikan', riwayatForm)
      }
      setShowRiwayatForm(false)
      setEditRiwayat(null)
      const res = await api.get('/pendidik/riwayat-pendidikan')
      setRiwayat(res.data.data || [])
    } catch (err) {
      setError(err.response?.data?.message || 'Gagal menyimpan riwayat pendidikan')
    } finally {
      setSavingRiwayat(false)
    }
  }

  const handleHapusRiwayat = async (id) => {
    if (!window.confirm('Hapus riwayat pendidikan ini?')) return
    try {
      await api.delete(`/pendidik/riwayat-pendidikan/${id}`)
      setRiwayat(prev => prev.filter(r => r.id_riwayat !== id))
    } catch (err) {
      setError(err.response?.data?.message || 'Gagal menghapus riwayat')
    }
  }

  // Avatar yang ditampilkan di header: prioritas fotoBaru.preview > profil.foto_url > inisial
  const initials = (nama) => nama?.split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase() || 'PD'
  const avatarSrc = fotoBaru?.preview || profil?.foto_url || null
  const inputCls = 'w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#054a5c]/20 bg-white'

  if (loading) return (
    <div className="flex items-center justify-center h-64 text-gray-400 text-sm">Memuat profil...</div>
  )

  return (
    <div className="max-w-4xl space-y-5">
      {success && (
        <div className="bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm px-4 py-3 rounded-xl flex items-center gap-2">
          <CheckCircle size={15} /> {success}
        </div>
      )}
      {error && (
        <div className="bg-red-50 border border-red-200 text-red-600 text-sm px-4 py-3 rounded-xl flex items-center gap-2">
          <AlertCircle size={15} /> {error}
        </div>
      )}

      {/* ─── Header Card ─────────────────────────────────────────────────────── */}
      <div className="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div className="bg-gradient-to-r from-[#054a5c] to-[#0e7d71] h-24" />
        <div className="px-6 pb-6">
          <div className="flex items-end justify-between -mt-12 mb-4">

            {/* Avatar */}
            <div className="relative">
              <div className="w-24 h-24 rounded-2xl border-4 border-white shadow-md overflow-hidden bg-[#054a5c] flex items-center justify-center">
                {avatarSrc ? (
                  <img src={avatarSrc} alt="foto" className="w-full h-full object-cover" />
                ) : (
                  <span className="text-white text-2xl font-bold">{initials(profil?.nama)}</span>
                )}
              </div>

              {/* Badge foto baru (preview) */}
              {fotoBaru && (
                <div className="absolute -bottom-1 -right-1 bg-emerald-500 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full border-2 border-white">
                  BARU
                </div>
              )}

              {/* Tombol ganti foto — hanya muncul saat edit mode */}
              {showForm && (
                <button
                  type="button"
                  onClick={() => { setError(''); setShowFotoModal(true) }}
                  className="absolute inset-0 bg-black/50 rounded-2xl flex flex-col items-center justify-center opacity-0 hover:opacity-100 transition-opacity"
                >
                  <Camera size={18} className="text-white" />
                  <p className="text-white text-[9px] mt-0.5 font-medium">Ganti Foto</p>
                </button>
              )}
            </div>

            <div className="flex gap-2 mt-12">
              {!showForm ? (
                <button
                  onClick={() => { setShowForm(true); setSuccess(''); setError('') }}
                  disabled={hasPending}
                  title={hasPending ? 'Ada request pending yang belum diproses admin' : ''}
                  className="flex items-center gap-2 px-4 py-2 bg-[#054a5c] text-white rounded-xl text-sm font-medium hover:bg-[#033a47] disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  Edit Profil
                </button>
              ) : (
                <button onClick={cancelEdit}
                  className="flex items-center gap-2 px-4 py-2 border border-gray-200 text-gray-600 rounded-xl text-sm hover:bg-gray-50"
                >
                  <X size={14} /> Batal Edit
                </button>
              )}
            </div>
          </div>

          <h2 className="text-xl font-bold text-[#054a5c]">{profil?.nama || '—'}</h2>
          <p className="text-sm text-gray-500 mt-0.5">
            {profil?.jabatan || 'Pendidik'}
            {profil?.bidang_ajar ? ` • ${profil.bidang_ajar}` : ''}
            {profil?.unit_kerja ? ` • ${profil.unit_kerja}` : ''}
          </p>
          <div className="flex items-center gap-2 mt-2 flex-wrap">
            <span className={`text-xs px-2.5 py-1 rounded-full font-medium
              ${profil?.status_akun === 'aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}`}>
              {profil?.status_akun === 'aktif' ? '✅ Terverifikasi' : '⏳ Pending'}
            </span>
            {hasPending && (
              <span className="text-xs px-2.5 py-1 rounded-full font-medium bg-amber-100 text-amber-700">
                ⏳ Ada perubahan menunggu verifikasi
              </span>
            )}
          </div>
        </div>
      </div>

      <div className="grid grid-cols-3 gap-5">
        {/* ─── Kiri — Data Diri ──────────────────────────────────────────────── */}
        <div className="col-span-2 space-y-4">
          <div className="bg-white rounded-2xl shadow-sm p-5">
            <div className="flex items-center justify-between mb-4">
              <div className="flex items-center gap-2">
                <div className="w-8 h-8 bg-[#054a5c] rounded-lg flex items-center justify-center text-white text-sm">👤</div>
                <h3 className="font-bold text-[#054a5c]">Data Diri Lengkap</h3>
              </div>
              {profil?.updated_at && (
                <span className="text-xs text-gray-400">
                  Update: {new Date(profil.updated_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })}
                </span>
              )}
            </div>

            {!showForm ? (
              // ─── VIEW MODE ───────────────────────────────────────────────────
              <div className="grid grid-cols-2 gap-4">
                {[
                  { label: 'NIK', value: profil?.nik },
                  { label: 'Email', value: profil?.email },
                  { label: 'No. HP', value: profil?.no_hp },
                  { label: 'Tempat Lahir', value: profil?.tempat_lahir },
                  {
                    label: 'Tanggal Lahir', value: profil?.tanggal_lahir
                      ? new Date(profil.tanggal_lahir).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
                      : '—'
                  },
                  { label: 'Jenis Kelamin', value: profil?.jenis_kelamin },
                  { label: 'Status Kepegawaian', value: profil?.status_kepegawaian },
                  { label: 'Pendidikan Terakhir', value: profil?.pendidikan_terakhir },
                  { label: 'Jabatan', value: profil?.jabatan },
                  { label: 'Bidang Ajar', value: profil?.bidang_ajar },
                  { label: 'Unit Kerja', value: profil?.unit_kerja },
                ].map((item, i) => (
                  <div key={i}>
                    <p className="text-[10px] text-gray-400 uppercase font-bold tracking-wide mb-1">{item.label}</p>
                    <p className="text-sm font-medium text-gray-700">{item.value || '—'}</p>
                  </div>
                ))}
                <div className="col-span-2">
                  <p className="text-[10px] text-gray-400 uppercase font-bold tracking-wide mb-1">Alamat</p>
                  <p className="text-sm font-medium text-gray-700">{profil?.alamat || '—'}</p>
                </div>
              </div>
            ) : (
              // ─── EDIT MODE ────────────────────────────────────────────────────
              <form onSubmit={handleAjukan} className="space-y-4">
                <div className="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-sm text-amber-700">
                  ⚠️ Semua perubahan (termasuk foto) akan diajukan ke admin untuk diverifikasi.
                </div>

                {/* Foto preview jika sudah dipilih */}
                {fotoBaru && (
                  <div className="flex items-center gap-3 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3">
                    <img src={fotoBaru.preview} alt="preview" className="w-12 h-12 rounded-xl object-cover flex-shrink-0 border border-emerald-300" />
                    <div className="flex-1 min-w-0">
                      <p className="text-sm font-semibold text-emerald-700">Foto baru dipilih</p>
                      <p className="text-xs text-emerald-600 truncate">{fotoBaru.file.name}</p>
                    </div>
                    <button type="button" onClick={handleHapusFotoBaru}
                      className="text-emerald-500 hover:text-red-500 transition-colors flex-shrink-0">
                      <X size={16} />
                    </button>
                  </div>
                )}

                <div className="grid grid-cols-2 gap-4">
                  {Object.entries(FIELD_LABELS).map(([key, label]) => (
                    <div key={key} className={key === 'alamat' ? 'col-span-2' : ''}>
                      <label className="text-xs text-gray-500 font-medium block mb-1.5">{label}</label>
                      {key === 'alamat' ? (
                        <textarea value={form[key]} onChange={e => set(key, e.target.value)}
                          className={inputCls + ' resize-none'} rows={2} />
                      ) : key === 'jenis_kelamin' ? (
                        <select value={form[key]} onChange={e => set(key, e.target.value)} className={inputCls}>
                          <option value="">Pilih</option>
                          <option value="Laki-laki">Laki-laki</option>
                          <option value="Perempuan">Perempuan</option>
                        </select>
                      ) : key === 'unit_kerja' ? (
                        <select value={form[key]} onChange={e => set(key, e.target.value)} className={inputCls}>
                          <option value="">Pilih Unit</option>
                          {['Unit SD', 'Unit SMP', 'Unit SMA', 'Unit SMK', 'Yayasan/Pusat'].map(u => (
                            <option key={u} value={u}>{u}</option>
                          ))}
                        </select>
                      ) : key === 'pendidikan_terakhir' ? (
                        <select value={form[key]} onChange={e => set(key, e.target.value)} className={inputCls}>
                          <option value="">Pilih</option>
                          {['SMA/SMK Sederajat', 'D3', 'D4', 'S1', 'S2', 'S3'].map(v => (
                            <option key={v} value={v}>{v}</option>
                          ))}
                        </select>
                      ) : key === 'tanggal_lahir' ? (
                        <input type="date" value={form[key]} onChange={e => set(key, e.target.value)} className={inputCls} />
                      ) : (
                        <input type="text" value={form[key]} onChange={e => set(key, e.target.value)}
                          placeholder={`Masukkan ${label.toLowerCase()}`} className={inputCls} />
                      )}
                    </div>
                  ))}
                </div>
                <div className="flex gap-3 pt-2">
                  <button type="submit" disabled={saving || hasPending}
                    className="flex items-center gap-2 bg-[#054a5c] text-white px-5 py-2.5 rounded-xl text-sm font-medium hover:bg-[#033a47] disabled:opacity-60">
                    <Send size={13} /> {saving ? 'Mengajukan...' : 'Ajukan Perubahan'}
                  </button>
                </div>
              </form>
            )}
          </div>

          {/* Riwayat Pendidikan */}
          <div className="bg-white rounded-2xl shadow-sm p-5">
            <div className="flex items-center justify-between mb-4">
              <div className="flex items-center gap-2">
                <div className="w-8 h-8 bg-[#054a5c] rounded-lg flex items-center justify-center">
                  <GraduationCap size={15} className="text-white" />
                </div>
                <h3 className="font-bold text-[#054a5c]">Riwayat Pendidikan</h3>
              </div>
              <button
                onClick={() => bukaFormRiwayat()}
                className="flex items-center gap-1.5 px-3 py-1.5 bg-[#054a5c] text-white rounded-lg text-xs font-medium hover:bg-[#033a47]"
              >
                <Plus size={13} /> Tambah
              </button>
            </div>

            {riwayat.length === 0 ? (
              <p className="text-sm text-gray-400 text-center py-6">Belum ada riwayat pendidikan</p>
            ) : (
              <div className="space-y-3">
                {riwayat.map(r => (
                  <div key={r.id_riwayat} className="flex items-start gap-3 p-3 bg-gray-50 rounded-xl">
                    <div className="w-10 h-10 bg-[#054a5c] rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                      {r.jenjang}
                    </div>
                    <div className="flex-1 min-w-0">
                      <p className="text-sm font-semibold text-gray-800">{r.institusi}</p>
                      <p className="text-xs text-gray-500">{r.jurusan || '—'}{r.tahun_lulus ? ` • Lulus ${r.tahun_lulus}` : ''}</p>
                    </div>
                    <div className="flex gap-1 flex-shrink-0">
                      <button onClick={() => bukaFormRiwayat(r)}
                        className="p-1.5 text-gray-400 hover:text-[#054a5c] hover:bg-white rounded-lg transition-colors">
                        <Pencil size={13} />
                      </button>
                      <button onClick={() => handleHapusRiwayat(r.id_riwayat)}
                        className="p-1.5 text-gray-400 hover:text-red-500 hover:bg-white rounded-lg transition-colors">
                        <Trash2 size={13} />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            )}

            {/* Inline form tambah/edit riwayat */}
            {showRiwayatForm && (
              <form onSubmit={handleSimpanRiwayat} className="mt-4 border border-[#054a5c]/20 rounded-xl p-4 bg-[#f0f7fa] space-y-3">
                <p className="text-xs font-semibold text-[#054a5c]">
                  {editRiwayat ? 'Edit Riwayat Pendidikan' : 'Tambah Riwayat Pendidikan'}
                </p>
                <div className="grid grid-cols-2 gap-3">
                  <div className="col-span-2">
                    <label className="text-xs text-gray-500 block mb-1">Nama Institusi *</label>
                    <input className={inputCls} placeholder="Contoh: Universitas Indonesia"
                      value={riwayatForm.institusi}
                      onChange={e => setRiwayatForm(f => ({ ...f, institusi: e.target.value }))} required />
                  </div>
                  <div>
                    <label className="text-xs text-gray-500 block mb-1">Jenjang *</label>
                    <select className={inputCls} required
                      value={riwayatForm.jenjang}
                      onChange={e => setRiwayatForm(f => ({ ...f, jenjang: e.target.value }))}>
                      <option value="">Pilih</option>
                      {JENJANG_OPT.map(j => <option key={j} value={j}>{j}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className="text-xs text-gray-500 block mb-1">Tahun Lulus</label>
                    <input className={inputCls} type="number" placeholder="2020" min="1950" max={new Date().getFullYear() + 1}
                      value={riwayatForm.tahun_lulus}
                      onChange={e => setRiwayatForm(f => ({ ...f, tahun_lulus: e.target.value }))} />
                  </div>
                  <div className="col-span-2">
                    <label className="text-xs text-gray-500 block mb-1">Program Studi / Jurusan</label>
                    <input className={inputCls} placeholder="Contoh: Pendidikan Matematika"
                      value={riwayatForm.jurusan}
                      onChange={e => setRiwayatForm(f => ({ ...f, jurusan: e.target.value }))} />
                  </div>
                </div>
                <div className="flex gap-2 pt-1">
                  <button type="submit" disabled={savingRiwayat}
                    className="flex items-center gap-1.5 bg-[#054a5c] text-white px-4 py-2 rounded-lg text-xs font-medium hover:bg-[#033a47] disabled:opacity-60">
                    <Send size={11} /> {savingRiwayat ? 'Menyimpan...' : 'Simpan'}
                  </button>
                  <button type="button" onClick={() => { setShowRiwayatForm(false); setEditRiwayat(null) }}
                    className="px-4 py-2 border border-gray-200 text-gray-600 rounded-lg text-xs hover:bg-gray-50">
                    Batal
                  </button>
                </div>
              </form>
            )}
          </div>
        </div>

        {/* ─── Kanan — Riwayat Request ───────────────────────────────────────── */}
        <div className="space-y-4">
          <div className="bg-white rounded-2xl shadow-sm p-5">
            <div className="flex items-center justify-between mb-3">
              <h3 className="font-bold text-[#054a5c] text-sm">Riwayat Request</h3>
              {perubahan.length > 0 && (
                <button onClick={() => navigate('/pendidik/riwayat-perubahan')}
                  className="text-xs text-[#054a5c] hover:underline flex items-center gap-0.5">
                  Semua <ChevronRight size={12} />
                </button>
              )}
            </div>
            {perubahan.length === 0 ? (
              <p className="text-xs text-gray-400 text-center py-4">Belum ada request perubahan</p>
            ) : (
              <div className="space-y-3">
                {perubahan.slice(0, 5).map(p => {
                  const s = STATUS_BADGE[p.status] || STATUS_BADGE.pending
                  const Icon = s.Icon
                  const fields = Object.entries(p.data_baru || {})
                  const adaFoto = !!p.foto_profil_baru
                  return (
                    <div key={p.id_perubahan} className="border border-gray-100 rounded-xl p-3">
                      <div className="flex items-center justify-between mb-2">
                        <span className="text-xs font-medium text-gray-600">Perubahan Profil</span>
                        <span className={`text-xs px-2 py-0.5 rounded-full font-medium flex items-center gap-1 ${s.cls}`}>
                          <Icon size={10} /> {s.label}
                        </span>
                      </div>
                      {adaFoto && (
                        <div className="flex items-center gap-2 mb-2">
                          <FotoPerubahanPreview path={p.foto_profil_baru} status={p.status} />
                          <span className="text-xs text-purple-600 flex items-center gap-1">
                            <ImageIcon size={10} /> Foto profil diubah
                          </span>
                        </div>
                      )}
                      <div className="space-y-1">
                        {fields.slice(0, 3).map(([k, v]) => (
                          <div key={k} className="text-xs text-gray-500">
                            <span className="font-medium">{FIELD_LABELS[k] || k}:</span>{' '}
                            <span className="text-emerald-600">{v}</span>
                          </div>
                        ))}
                        {fields.length > 3 && (
                          <p className="text-xs text-gray-400">+{fields.length - 3} field lainnya</p>
                        )}
                      </div>
                      {p.catatan && (
                        <p className="text-xs text-red-500 mt-2 bg-red-50 px-2 py-1 rounded-lg">
                          Catatan: {p.catatan}
                        </p>
                      )}
                      <p className="text-[10px] text-gray-300 mt-2">
                        {new Date(p.created_at).toLocaleDateString('id-ID')}
                      </p>
                    </div>
                  )
                })}
              </div>
            )}
          </div>
        </div>
      </div>

      {/* ─── Modal Foto (hanya saat edit mode) ───────────────────────────────── */}
      {showFotoModal && showForm && (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
          onClick={e => e.target === e.currentTarget && setShowFotoModal(false)}>
          <div className="bg-white rounded-2xl w-full max-w-sm p-6 shadow-xl">
            <div className="flex items-center justify-between mb-4">
              <h3 className="font-bold text-gray-800">Ganti Foto Profil</h3>
              <button onClick={() => setShowFotoModal(false)} className="text-gray-400 hover:text-gray-600">
                <X size={18} />
              </button>
            </div>

            <p className="text-xs text-amber-600 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 mb-4">
              Foto baru akan diajukan bersama perubahan profil dan memerlukan verifikasi admin.
            </p>

            {/* Preview current / new */}
            <div className="flex flex-col items-center mb-5">
              <div className="w-32 h-32 rounded-2xl overflow-hidden bg-[#054a5c] flex items-center justify-center mb-2 shadow-md border-4 border-gray-100">
                {fotoBaru?.preview ? (
                  <img key={fotoBaru.preview} src={fotoBaru.preview} alt="preview baru" className="w-full h-full object-cover" />
                ) : profil?.foto_url ? (
                  <img src={profil.foto_url} alt="foto saat ini" className="w-full h-full object-cover" />
                ) : (
                  <span className="text-white text-3xl font-bold">{initials(profil?.nama)}</span>
                )}
              </div>
              <p className="text-xs text-gray-400">
                {fotoBaru ? `✓ Dipilih: ${fotoBaru.file.name}` : 'Foto saat ini'}
              </p>
            </div>

            {/* Input file tersembunyi */}
            <input
              type="file"
              className="hidden"
              accept="image/jpeg,image/png,image/jpg,image/webp"
              ref={fotoInputRef}
              onChange={handlePilihFoto}
            />

            <div className="space-y-2">
              <button type="button"
                onClick={() => fotoInputRef.current?.click()}
                className="flex items-center justify-center gap-2 w-full bg-[#054a5c] text-white py-2.5 rounded-xl text-sm font-medium hover:bg-[#033a47] transition-colors">
                <Camera size={15} /> {fotoBaru ? 'Ganti Pilihan' : 'Pilih Foto Baru'}
              </button>

              {fotoBaru && (
                <button type="button" onClick={handleHapusFotoBaru}
                  className="flex items-center justify-center gap-2 w-full border border-red-200 text-red-500 py-2.5 rounded-xl text-sm hover:bg-red-50 transition-colors">
                  <Trash2 size={14} /> Batalkan Pilihan Foto
                </button>
              )}

              <button type="button" onClick={() => setShowFotoModal(false)}
                className="w-full border border-gray-200 text-gray-600 py-2.5 rounded-xl text-sm hover:bg-gray-50 transition-colors">
                {fotoBaru ? 'Selesai' : 'Batal'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}