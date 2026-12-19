import { apiRequest } from './apiClient'
import type { ApiSuccess } from '@/types/api'

export interface RegistrationRule {
  title: string
  content: string
}

export interface RegistrationOptions {
  rules: RegistrationRule[]
  member_types: Array<{ id: number; code: string; name: string }>
  identity_types: string[]
  education_levels: string[]
  jobs: string[]
  religions: string[]
  marital_statuses: string[]
  loan_locations: string[]
  loan_collection_types: string[]
}

export interface RegistrationSuccessResult {
  id: number
  member_no: string
  fullname: string
  register_date: string | null
  end_date: string | null
  status_id: number
}

export function fetchRegistrationOptions() {
  return apiRequest<ApiSuccess<RegistrationOptions>>('/public/member-registration/options')
}

export function submitPublicRegistration(payload: Record<string, unknown>) {
  return apiRequest<ApiSuccess<RegistrationSuccessResult>>(
    '/public/member-registration/register',
    {
      method: 'POST',
      body: JSON.stringify(payload),
    },
  )
}
