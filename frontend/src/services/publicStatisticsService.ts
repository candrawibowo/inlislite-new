import { apiRequest } from './apiClient'
import type { ApiSuccess } from '@/types/api'

export interface PieStat {
  labels: string[]
  data: number[]
}

export interface PublicStatisticsPayload {
  periode: 'bulanan' | 'tahunan'
  labels: string[]
  range: {
    start: string
    end: string
  }
  charts: {
    visits_growth: {
      non_anggota: number[]
      anggota: number[]
      rombongan: number[]
    }
    visits_age: PieStat
    members_growth: Array<{ label: string; data: number[] }>
    members_education: PieStat
    collections_growth: {
      judul: number[]
      eksemplar: number[]
      digital: number[]
    }
    collections_subject: PieStat
    loans_growth: {
      judul: number[]
      eksemplar: number[]
    }
    loans_subject: PieStat
    reads_growth: {
      judul: number[]
      eksemplar: number[]
    }
    reads_subject: PieStat
  }
}

export function fetchPublicStatistics(params: Record<string, string | number>) {
  const qs = new URLSearchParams()
  Object.entries(params).forEach(([k, v]) => {
    qs.set(k, String(v))
  })
  return apiRequest<ApiSuccess<PublicStatisticsPayload>>(
    `/public/statistics?${qs.toString()}`,
  )
}
