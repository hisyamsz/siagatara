export function registerAdminUsers(Alpine) {
    Alpine.data('adminUsers', () => ({
        confirmModalOpen: false,
        targetUserName: '',
        targetUserEmail: '',
        targetNextRole: 'admin',
        targetRoleTransition: '',
        targetActionUrl: '',
        openRoleModal(userName, userEmail, nextRole, transitionLabel, actionUrl) {
            this.targetUserName = userName;
            this.targetUserEmail = userEmail;
            this.targetNextRole = nextRole;
            this.targetRoleTransition = transitionLabel;
            this.targetActionUrl = actionUrl;
            this.confirmModalOpen = true;
        },
    }));
}
