class RegistrationProfileController {
    constructor() {
        this.profile = document.getElementById('perfil');
        this.bloodTypeField = document.getElementById('bloodTypeField');
        this.bloodType = document.getElementById('tipo_sanguineo');
        if (!this.profile || !this.bloodTypeField || !this.bloodType) return;
        this.profile.addEventListener('change', () => this.update());
        this.update();
    }

    update() {
        const isStudent = this.profile.value === 'aluno';
        this.bloodTypeField.hidden = !isStudent;
        this.bloodType.required = isStudent;
        if (!isStudent) this.bloodType.value = '';
    }
}

document.addEventListener('DOMContentLoaded', () => new RegistrationProfileController());
