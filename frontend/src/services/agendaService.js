// Worker agenda, walk-ins and own stats (RQ-11).
import { notConnected } from '@/services/notConnected'

export const getAgenda = async () => []
export const getWorkerServices = async () => []
export const getWorkerStats = async () => ({ day: 0, week: 0, month: 0 })
export const startAppointment = () => notConnected()
export const completeAppointment = () => notConnected()
export const registerWalkIn = () => notConnected()
