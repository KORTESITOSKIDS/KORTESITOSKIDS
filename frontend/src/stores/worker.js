import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as workerService from '@/services/workerService'
import { useSessionStore } from '@/stores/session'

export const useWorkerStore = defineStore('worker', () => {
  const team = ref([])
  const teamLoading = ref(false)
  const teamError = ref('')
  const member = ref(null)
  const memberLoading = ref(false)
  const memberError = ref('')
  const types = ref([])
  const typesLoading = ref(false)
  const typesError = ref('')
  let teamRequest = 0
  let memberRequest = 0

  const activeTypes = computed(() => types.value.filter((type) => type.active))

  // Asked again every time the screen opens: invitations expire and other admins change the team.
  async function loadTeam() {
    const request = ++teamRequest
    teamLoading.value = true
    teamError.value = ''
    try {
      const { data } = await workerService.listTeam()
      if (request === teamRequest) team.value = data
    } catch (cause) {
      if (request === teamRequest) teamError.value = cause.message
    } finally {
      if (request === teamRequest) teamLoading.value = false
    }
  }

  async function loadMember(id) {
    const request = ++memberRequest
    if (member.value?.id !== id) member.value = null
    memberLoading.value = true
    memberError.value = ''
    try {
      const { data } = await workerService.getTeamMember(id)
      if (request === memberRequest) member.value = data
    } catch (cause) {
      if (request === memberRequest) memberError.value = cause.message
    } finally {
      if (request === memberRequest) memberLoading.value = false
    }
  }

  // The list keeps the short version of the same person.
  function keep(updated) {
    memberRequest++
    memberLoading.value = false
    member.value = updated
    const { phone, services, bio, ...summary } = updated
    team.value = team.value.map((person) => (person.id === updated.id ? summary : person))
    const session = useSessionStore()
    if (session.user?.id === updated.id) session.syncUser({ name: updated.name, avatar: updated.avatar })
  }

  async function invite(details) {
    const { message } = await workerService.inviteStaff(details)
    loadTeam()
    return message
  }

  async function updateMember(id, details) {
    const { data, message } = await workerService.updateTeamMember(id, details)
    keep(data)
    return message
  }

  async function setMemberStatus(id, active) {
    const { data, message } = await workerService.setTeamMemberStatus(id, active)
    keep(data)
    return message
  }

  // Without an image, the photo is removed.
  async function saveMemberPhoto(id, image, onUploadProgress) {
    const { data, message } = image
      ? await workerService.saveTeamMemberPhoto(id, image, onUploadProgress)
      : await workerService.removeTeamMemberPhoto(id)
    keep(data)
    return message
  }

  // The list shows the new link at once; the person page reloads only if it is open.
  async function resendInvitation(person) {
    const { data, message } = await workerService.resendInvitation(person.invitation.id)
    const { id, client_account, expires_at, last_sent_at } = data
    team.value = team.value.map((other) =>
      other.id === person.id
        ? { ...other, status: 'pending', invitation: { id, client_account, expires_at, last_sent_at } }
        : other,
    )
    if (member.value?.id === person.id) await loadMember(person.id)
    return message
  }

  async function cancelInvitation(person) {
    const { message } = await workerService.cancelInvitation(person.invitation.id)
    // The page stays as it is while it goes back to the list.
    team.value = team.value.filter((other) => other.id !== person.id)
    return message
  }

  async function loadTypes({ force = false } = {}) {
    if ((types.value.length && !force) || typesLoading.value) return

    typesLoading.value = true
    typesError.value = ''
    try {
      const { data } = await workerService.listWorkerTypes()
      types.value = data
    } catch (cause) {
      typesError.value = cause.message
    } finally {
      typesLoading.value = false
    }
  }

  async function saveType(id, details) {
    const { data, message } = id
      ? await workerService.updateWorkerType(id, details)
      : await workerService.createWorkerType(details)
    const others = types.value.filter((type) => type.id !== data.id)
    types.value = [...others, data].sort((a, b) => a.name.localeCompare(b.name, 'es'))
    return message
  }

  async function deleteType(id) {
    const { message } = await workerService.deleteWorkerType(id)
    types.value = types.value.filter((type) => type.id !== id)
    return message
  }

  return {
    team,
    teamLoading,
    teamError,
    member,
    memberLoading,
    memberError,
    types,
    activeTypes,
    typesLoading,
    typesError,
    loadTeam,
    loadMember,
    invite,
    updateMember,
    setMemberStatus,
    saveMemberPhoto,
    resendInvitation,
    cancelInvitation,
    loadTypes,
    saveType,
    deleteType,
  }
})
