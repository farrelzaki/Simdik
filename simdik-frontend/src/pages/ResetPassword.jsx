import { useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { Lock, Eye, EyeOff, CheckCircle, XCircle } from 'lucide-react'
import api from '../lib/axios'

/**
 * Halaman ini diakses dari link email reset password.
 * URL format: /reset-password?token=xxx&email=yyy&role=zzz
 */
export default function ResetPassword() {
  const navigate = useNavigate()
  const [searchParams] = useSearchParams()

  const token = searchParams.get('token') || ''
  const email = searchParams.get('email') || ''
  const role  = searchParams.get('role')  || 'pendidik'

  const [password, setPassword]       = useState('')
  const [confirm, setConfirm]         = useState('')
  const [showPass, setShowPass]       = useState(false)
  const [showConfirm, setShowConfirm] = useState(false)
  const [loading, setLoading]         = useState(false)
  const [error, setError]             = useState('')
  const [success, setSuccess]         = useState(false)

  // Validasi token dari URL — jika tidak ada, tampilkan pesan error
  if (!token || !email) {
    return (
      <div className="min-h-screen bg-gradient-to-br from-[#b8d4e8] via-[#d4e8d8] to-[#c8dce8] flex items-center justify-center p-4">
        <div className="bg-white rounded-2xl shadow-lg p-8 max-w-sm w-full text-center">
          <XCircle size={48} className="mx-auto text-red-400 mb-4" />
          <h2 className="text-base font-bold text-gray-800 mb-2">Link Tidak Valid</h2>
          <p className="text-sm text-gray-500 mb-6">
            Link reset password tidak valid atau sudah kadaluarsa.
            Silakan minta link baru dari halaman login.
          </p>
          <button
            onClick={() => navigate('/login')}
            className="w-full bg-[#1a4a6b] text-white py-2.5 rounded-xl text-sm font-semibold hover:bg-[#15395a]"
          >
            Kembali ke Login
          </button>
        </div>
      </div>
    )
  }

  const handleSubmit = async (e) => {
    e.preventDefault()
    setError('')

    if (password !== confirm) {
      setError('Konfirmasi password tidak cocok.')
      return
    }
    if (password.length < 8) {
      setError('Password minimal 8 karakter.')
      return
    }

    setLoading(true)
    try {
      await api.post('/auth/reset-password', {
        token,
        email,
        role,
        password,
        password_confirmation: confirm,
      })
      setSuccess(true)
    } catch (err) {
      setError(
        err.response?.data?.message || 'Gagal mereset password. Link mungkin sudah kadaluarsa.'
      )
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen bg-gradient-to-br from-[#b8d4e8] via-[#d4e8d8] to-[#c8dce8] flex flex-col items-center justify-center p-4">
      <div className="w-full max-w-sm bg-white rounded-3xl shadow-lg p-8">

        {/* Logo */}
        <div className="flex flex-col items-center mb-8">
          <div className="w-12 h-12 mb-4">
            <svg viewBox="0 0 100 100" className="w-full h-full">
              <polygon points="50,5 95,27.5 95,72.5 50,95 5,72.5 5,27.5" fill="#1a4a6b" />
              <polygon points="50,15 85,32.5 85,67.5 50,85 15,67.5 15,32.5" fill="#2a6a9b" />
              <path d="M35 40 Q50 25 65 40 L65 65 Q50 75 35 65 Z" fill="#e8a020" />
            </svg>
          </div>
          <h1 className="text-xl font-bold text-[#1a4a6b]">Reset Password</h1>
          <p className="text-sm text-gray-400 mt-1">{email}</p>
        </div>

        {success ? (
          <div className="text-center">
            <CheckCircle size={48} className="mx-auto text-green-500 mb-4" />
            <p className="text-sm font-semibold text-gray-800 mb-2">Password Berhasil Direset</p>
            <p className="text-sm text-gray-500 mb-6">
              Silakan login dengan password baru Anda.
            </p>
            <button
              onClick={() => navigate('/login')}
              className="w-full bg-[#1a4a6b] text-white py-2.5 rounded-xl text-sm font-semibold hover:bg-[#15395a]"
            >
              Ke Halaman Login
            </button>
          </div>
        ) : (
          <form onSubmit={handleSubmit} className="space-y-4">
            {error && (
              <div className="bg-red-50 text-red-600 text-sm px-4 py-3 rounded-xl border border-red-100">
                {error}
              </div>
            )}

            {/* Password Baru */}
            <div>
              <label className="text-sm font-medium text-gray-700 block mb-1.5">
                Password Baru
              </label>
              <div className="relative">
                <Lock size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400" />
                <input
                  type={showPass ? 'text' : 'password'}
                  value={password}
                  onChange={e => setPassword(e.target.value)}
                  required
                  placeholder="Minimal 8 karakter"
                  className="w-full pl-10 pr-10 py-3 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#1a4a6b]/20"
                />
                <button type="button" onClick={() => setShowPass(!showPass)}
                  className="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                  {showPass ? <EyeOff size={16} /> : <Eye size={16} />}
                </button>
              </div>
            </div>

            {/* Konfirmasi Password */}
            <div>
              <label className="text-sm font-medium text-gray-700 block mb-1.5">
                Konfirmasi Password Baru
              </label>
              <div className="relative">
                <Lock size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400" />
                <input
                  type={showConfirm ? 'text' : 'password'}
                  value={confirm}
                  onChange={e => setConfirm(e.target.value)}
                  required
                  placeholder="Ulangi password baru"
                  className="w-full pl-10 pr-10 py-3 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#1a4a6b]/20"
                />
                <button type="button" onClick={() => setShowConfirm(!showConfirm)}
                  className="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                  {showConfirm ? <EyeOff size={16} /> : <Eye size={16} />}
                </button>
              </div>
            </div>

            <button
              type="submit"
              disabled={loading}
              className="w-full flex items-center justify-center gap-2 bg-[#1a4a6b] text-white py-3 rounded-xl text-sm font-semibold hover:bg-[#15395a] disabled:opacity-60 mt-2"
            >
              {loading ? 'Menyimpan...' : 'Simpan Password Baru'}
            </button>
          </form>
        )}
      </div>
      <p className="text-xs text-gray-500 mt-6">© {new Date().getFullYear()} YAYASAN IHSAN TAUHID</p>
    </div>
  )
}
