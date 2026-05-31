import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import { Clock, CheckCircle, XCircle, ChevronLeft, FileText, User, Filter, Download } from 'lucide-react'
import api from '../../lib/axios'
import { downloadFile } from '../../lib/fileHelper'

const FIELD_LABELS = {
  nama: 'Nama Lengkap', no_hp: 'No. HP', alamat: 'Alamat',
  pendidikan_terakhir: 'Pendidikan Terakhir', jabatan: 'Jabatan',
  unit_kerja: 'Unit Kerja', tempat_lahir: 'Tempat Lahir',
  tanggal_lahir: 'Tanggal Lahir', jenis_kelamin: 'Jenis Kelamin',
  bidang_ajar: 'Bidang Ajar', status_kepegawaian: 'Status Kepegawaian',
  data_identitas: 'KTP / Identitas', data_kualifikasi: 'Ijazah',
  data_sertifikasi: 'Sertifikasi',
}

const STATUS_CFG = {
  pending: { cls: 'bg-amber-100 text-amber-700', Icon: Clock, label: 'Menunggu Review' },
  disetujui: { cls: 'bg-emerald-100 text-emerald-700', Icon: CheckCircle, label: 'Disetujui' },
  ditolak: { cls: 'bg-red-100 text-red-600', Icon: XCircle, label: 'Ditolak' },
}

const formatTanggal = (dateStr) => {
  if (!dateStr) return '—'
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric', month: 'long', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
  })
}

export default function RiwayatPerubahan() {
  const navigate = useNavigate()
  const [list, setList] = useState([])
  const [loading, setLoading] = useState(true)
  const [filter, setFilter] = useState('semua')   // semua | profil | dokumen
  const [statusFilter, setStatusFilter] = useState('semua') // semua | pending | disetujui | ditolak
  const [expanded, setExpanded] = useState(null)

  useEffect(() => {
    api.get('/pendidik/perubahan')
      .then(res => setList(res.data.data || []))
      .catch(() => { })
      .finally(() => setLoading(false))
  }, [])

  const filtered = list.filter(p => {
    if (filter !== 'semua' && p.tipe !== filter) return false
    if (statusFilter !== 'semua' && p.status !== statusFilter) return false
    return true
  })

  return (
    <div className="space-y-5 max-w-4xl">
      {/* Header */}
      <div className="flex items-center gap-4">
        <button onClick={() => navigate('/pendidik/dashboard')}
          className="p-2 rounded-xl border border-gray-200 text-gray-500 hover:bg-gray-50">
          <ChevronLeft size={18} />
        </button>
        <div>
          <p className="text-xs text-gray-400 mb-0.5">Pendidik / Riwayat Perubahan</p>
          <h1 className="text-2xl font-bold text-[#054a5c]">Riwayat Perubahan</h1>
        </div>
      </div>

      {/* Filter bar */}
      <div className="bg-white rounded-2xl shadow-sm p-4 flex items-center gap-3 flex-wrap">
        <div className="flex items-center gap-1 text-xs text-gray-500">
          <Filter size={13} /> Tipe:
        </div>
        {[
          { val: 'semua', label: 'Semua' },
          { val: 'profil', label: 'Profil' },
          { val: 'dokumen', label: 'Dokumen' },
        ].map(opt => (
          <button key={opt.val} onClick={() => setFilter(opt.val)}
            className={`px-3 py-1.5 rounded-lg text-xs font-medium transition-all
              ${filter === opt.val ? 'bg-[#054a5c] text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'}`}>
            {opt.label}
          </button>
        ))}

        <div className="w-px h-5 bg-gray-200 mx-1" />

        <div className="flex items-center gap-1 text-xs text-gray-500">Status:</div>
        {[
          { val: 'semua', label: 'Semua' },
          { val: 'pending', label: 'Pending' },
          { val: 'disetujui', label: 'Disetujui' },
          { val: 'ditolak', label: 'Ditolak' },
        ].map(opt => (
          <button key={opt.val} onClick={() => setStatusFilter(opt.val)}
            className={`px-3 py-1.5 rounded-lg text-xs font-medium transition-all
              ${statusFilter === opt.val ? 'bg-[#054a5c] text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'}`}>
            {opt.label}
          </button>
        ))}

        <div className="ml-auto text-xs text-gray-400">{filtered.length} entri</div>
      </div>

      {/* List */}
      {loading ? (
        <div className="text-center py-12 text-gray-400 text-sm">Memuat riwayat...</div>
      ) : filtered.length === 0 ? (
        <div className="bg-white rounded-2xl shadow-sm p-12 text-center">
          <FileText size={32} className="mx-auto text-gray-300 mb-3" />
          <p className="text-gray-400 text-sm">Tidak ada riwayat perubahan</p>
        </div>
      ) : (
        <div className="space-y-3">
          {filtered.map(p => {
            const s = STATUS_CFG[p.status] || STATUS_CFG.pending
            const Icon = s.Icon
            const isExp = expanded === p.id_perubahan
            const fields = Object.entries(p.data_baru || {})
            const isDokumen = p.tipe === 'dokumen'

            return (
              <div key={p.id_perubahan} className="bg-white rounded-2xl shadow-sm overflow-hidden">
                {/* Row header */}
                <button
                  onClick={() => setExpanded(isExp ? null : p.id_perubahan)}
                  className="w-full flex items-center gap-4 px-5 py-4 hover:bg-gray-50 transition-colors text-left"
                >
                  <div className={`w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 text-sm
                    ${isDokumen ? 'bg-purple-100 text-purple-600' : 'bg-blue-100 text-blue-600'}`}>
                    {isDokumen ? <FileText size={16} /> : <User size={16} />}
                  </div>
                  <div className="flex-1 min-w-0">
                    <p className="text-sm font-semibold text-gray-800">
                      Perubahan {isDokumen ? 'Dokumen' : 'Profil'}
                    </p>
                    <p className="text-xs text-gray-400 mt-0.5">{formatTanggal(p.created_at)}</p>
                  </div>
                  <div className="flex items-center gap-3">
                    <span className={`inline-flex items-center gap-1 text-xs px-2.5 py-1 rounded-full font-semibold ${s.cls}`}>
                      <Icon size={10} /> {s.label}
                    </span>
                    <span className="text-gray-400 text-xs">{isExp ? '▲' : '▼'}</span>
                  </div>
                </button>

                {/* Expanded detail */}
                {isExp && (
                  <div className="px-5 pb-5 border-t border-gray-100">
                    {p.catatan && (
                      <div className="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-600 mt-4 mb-3">
                        <span className="font-semibold">Catatan Admin:</span> {p.catatan}
                      </div>
                    )}

                    <div className="mt-4">
                      <p className="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">
                        {fields.length} Perubahan yang Diajukan
                      </p>
                      <div className="space-y-2">
                        {fields.map(([key, newVal]) => {
                          const label = FIELD_LABELS[key] || key
                          const oldVal = p.data_lama?.[key]
                          return (
                            <div key={key} className="grid grid-cols-3 gap-3 items-start py-2.5 border-b border-gray-50 last:border-0">
                              <span className="text-xs font-semibold text-gray-500 uppercase tracking-wide pt-0.5">
                                {label}
                              </span>
                              <div className="text-xs text-gray-500 line-through">
                                {isDokumen && oldVal ? (
                                  <button onClick={() => downloadFile(oldVal, `${label}_lama`)}
                                    className="flex items-center gap-1 text-gray-500 hover:text-gray-700 no-underline">
                                    <Download size={11} /> File Lama
                                  </button>
                                ) : (
                                  <span>{oldVal || '—'}</span>
                                )}
                              </div>
                              <div className="text-xs font-medium text-emerald-700">
                                {isDokumen ? (
                                  <button onClick={() => downloadFile(newVal, label)}
                                    className="flex items-center gap-1 bg-[#054a5c] text-white px-2.5 py-1 rounded-lg hover:bg-[#033a47]">
                                    <Download size={11} /> Unduh Baru
                                  </button>
                                ) : (
                                  <span className="bg-emerald-50 px-2 py-0.5 rounded-lg">{newVal}</span>
                                )}
                              </div>
                            </div>
                          )
                        })}
                      </div>
                    </div>
                  </div>
                )}
              </div>
            )
          })}
        </div>
      )}
    </div>
  )
}
