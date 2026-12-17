class ClassroomPortalController {
    constructor() {
        this.root = document.getElementById('classroomPortal');
        if (!this.root) return;

        this.role = this.root.dataset.classroomRole;
        this.roomId = null;
        this.polling = false;
        this.timerDeadlineAt = null;
        this.finishedRoomDisplayedId = null;
        this.currentClosureReason = null;

        this.bindEvents();
        this.refresh();
        window.setInterval(() => this.refresh(), 3000);
        window.setInterval(() => this.updateCountdown(), 1000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') this.refresh();
        });
    }

    bindEvents() {
        document.getElementById('createRoomButton')?.addEventListener('click', () => this.createRoom());
        document.getElementById('joinRoomButton')?.addEventListener('click', () => this.joinRoom());
        document.getElementById('startRoomButton')?.addEventListener('click', () => this.startRoom());
        document.getElementById('pauseRoomButton')?.addEventListener('click', () => this.pauseRoom());
        document.getElementById('resumeRoomButton')?.addEventListener('click', () => this.resumeRoom());
        document.getElementById('endRoomButton')?.addEventListener('click', () => this.endRoom());
        document.getElementById('classroomCode')?.addEventListener('input', (event) => {
            event.target.value = event.target.value.toUpperCase().replace(/[^A-F0-9]/g, '').slice(0, 6);
        });
        document.getElementById('classroomCode')?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') this.joinRoom();
        });
    }

    async createRoom() {
        const button = document.getElementById('createRoomButton');
        this.setMessage('teacherRoomMessage', '', '');
        if (button) button.disabled = true;
        try {
            await ApiClient.post(window.appUrl('api/classrooms/create.php'));
            await this.refresh();
            this.setMessage('teacherRoomMessage', 'Sala criada. Compartilhe o código com seus alunos.', 'success');
        } catch (error) {
            this.setMessage('teacherRoomMessage', error.message, 'error');
        } finally {
            if (button) button.disabled = false;
        }
    }

    async joinRoom() {
        const input = document.getElementById('classroomCode');
        const button = document.getElementById('joinRoomButton');
        const code = input?.value.trim().toUpperCase() || '';
        this.setMessage('studentRoomMessage', '', '');
        if (button) button.disabled = true;
        try {
            await ApiClient.post(window.appUrl('api/classrooms/join.php'), { codigo: code });
            if (input) input.value = '';
            await this.refresh();
            this.setMessage('studentRoomMessage', 'Você entrou na sala. Aguarde o professor.', 'success');
        } catch (error) {
            this.setMessage('studentRoomMessage', error.message, 'error');
        } finally {
            if (button) button.disabled = false;
        }
    }

    async startRoom() {
        const button = document.getElementById('startRoomButton');
        const durationInput = document.getElementById('roomDuration');
        const duration = Number(durationInput?.value);
        if (!this.roomId) return;
        if (!Number.isInteger(duration) || duration < 1 || duration > 180) {
            this.setMessage('teacherRoomMessage', 'Escolha um tempo inteiro entre 1 e 180 minutos.', 'error');
            durationInput?.focus();
            return;
        }

        if (button) button.disabled = true;
        this.setMessage('teacherRoomMessage', '', '');
        try {
            await ApiClient.post(window.appUrl('api/classrooms/start.php'), {
                sala_id: this.roomId,
                tempo_minutos: duration
            });
            await this.refresh();
            this.setMessage('teacherRoomMessage', 'Quiz liberado! O cronômetro já está contando para todos os alunos.', 'success');
        } catch (error) {
            this.setMessage('teacherRoomMessage', error.message, 'error');
            if (button) button.disabled = false;
        }
    }

    async pauseRoom() {
        if (!this.roomId) return;
        const button = document.getElementById('pauseRoomButton');
        if (button) button.disabled = true;
        try {
            await ApiClient.post(window.appUrl('api/classrooms/pause.php'), { sala_id: this.roomId });
            await this.refresh();
            this.setMessage('teacherRoomMessage', 'Quiz pausado. As perguntas e o cronômetro estão suspensos.', 'success');
        } catch (error) {
            this.setMessage('teacherRoomMessage', error.message, 'error');
        } finally {
            if (button) button.disabled = false;
        }
    }

    async resumeRoom() {
        if (!this.roomId) return;
        const button = document.getElementById('resumeRoomButton');
        if (button) button.disabled = true;
        try {
            await ApiClient.post(window.appUrl('api/classrooms/resume.php'), { sala_id: this.roomId });
            await this.refresh();
            this.setMessage('teacherRoomMessage', 'Quiz retomado. O cronômetro voltou a contar.', 'success');
        } catch (error) {
            this.setMessage('teacherRoomMessage', error.message, 'error');
        } finally {
            if (button) button.disabled = false;
        }
    }

    async endRoom() {
        if (!this.roomId) return;
        if (!window.confirm('Encerrar o quiz agora? As respostas já registradas serão mantidas e o ranking será fechado.')) return;
        const button = document.getElementById('endRoomButton');
        if (button) button.disabled = true;
        try {
            await ApiClient.post(window.appUrl('api/classrooms/end.php'), { sala_id: this.roomId });
            await this.refresh();
            this.setMessage('teacherRoomMessage', 'Quiz encerrado. O ranking final está disponível.', 'success');
        } catch (error) {
            this.setMessage('teacherRoomMessage', error.message, 'error');
        } finally {
            if (button) button.disabled = false;
        }
    }

    async refresh() {
        if (this.polling || document.visibilityState === 'hidden') return;
        this.polling = true;
        try {
            const response = await ApiClient.get(window.appUrl('api/classrooms/state.php'));
            const data = response.data || {};
            if (this.role === 'professor') this.renderTeacher(data);
            if (this.role === 'aluno') this.renderStudent(data);
        } catch (error) {
            if (error.message && !error.message.toLowerCase().includes('sessão')) {
                this.setMessage(this.role === 'professor' ? 'teacherRoomMessage' : 'studentRoomMessage', error.message, 'error');
            }
        } finally {
            this.polling = false;
        }
    }

    renderTeacher(data) {
        const room = data.room;
        const createButton = document.getElementById('createRoomButton');
        const roomPanel = document.getElementById('teacherRoom');
        if (!room) {
            this.roomId = null;
            this.timerDeadlineAt = null;
            roomPanel.hidden = true;
            createButton.hidden = false;
            return;
        }

        this.roomId = Number(room.id);
        roomPanel.hidden = false;
        createButton.hidden = room.status !== 'encerrada';
        document.getElementById('teacherRoomCode').textContent = room.codigo;
        document.getElementById('teacherStudentCount').textContent = `(${room.participantes})`;

        const statusText = {
            aguardando: 'Sala aberta. Compartilhe o código e defina o tempo antes de liberar o quiz.',
            em_andamento: 'Quiz em andamento. Você pode pausar o tempo e as perguntas ou encerrar a atividade.',
            pausada: 'Quiz pausado. Os alunos não conseguem responder e o tempo restante está preservado.',
            encerrada: room.motivo_encerramento === 'todos_concluiram'
                ? 'Todos os alunos concluíram. Ranking final disponível.'
                : (room.motivo_encerramento === 'professor' ? 'Quiz encerrado pelo professor. Ranking final disponível.' : 'Tempo encerrado. Ranking final disponível.')
        };
        document.getElementById('teacherRoomStatus').textContent = statusText[room.status] || 'Status da sala indisponível.';

        const startButton = document.getElementById('startRoomButton');
        const pauseButton = document.getElementById('pauseRoomButton');
        const resumeButton = document.getElementById('resumeRoomButton');
        const endButton = document.getElementById('endRoomButton');
        const durationSetting = document.getElementById('teacherDurationSetting');
        const timer = document.getElementById('teacherRoomTimer');
        startButton.hidden = room.status !== 'aguardando';
        startButton.disabled = room.participantes < 1;
        startButton.textContent = room.participantes < 1 ? 'Aguardando pelo menos um aluno' : 'Liberar início do quiz';
        durationSetting.hidden = room.status !== 'aguardando';
        pauseButton.hidden = room.status !== 'em_andamento';
        resumeButton.hidden = room.status !== 'pausada';
        endButton.hidden = !['em_andamento', 'pausada'].includes(room.status);
        timer.hidden = !['em_andamento', 'pausada'].includes(room.status);

        if (room.status === 'em_andamento') {
            this.syncCountdown(room.segundos_restantes);
        } else if (room.status === 'pausada') {
            this.timerDeadlineAt = null;
            timer.textContent = `Quiz pausado · tempo restante: ${this.formatDuration(room.segundos_restantes)}`;
        } else {
            this.timerDeadlineAt = null;
        }

        const list = document.getElementById('teacherParticipants');
        list.replaceChildren();
        const participants = data.participants || [];
        if (!participants.length) {
            const empty = document.createElement('p');
            empty.className = 'muted';
            empty.textContent = 'Ainda não há alunos na sala.';
            list.appendChild(empty);
        } else {
            participants.forEach((student) => {
                const item = document.createElement('div');
                item.className = 'classroom-list-item';
                const name = document.createElement('strong');
                name.textContent = student.nome;
                const progress = document.createElement('span');
                const labels = {
                    concluido: 'Concluiu',
                    tempo_esgotado: 'Tempo encerrado',
                    respondendo: 'Respondendo'
                };
                const status = labels[student.status] || (room.status === 'em_andamento' ? 'Aguardando primeira resposta' : 'Na sala de espera');
                progress.textContent = `${status} · ${student.respostas}/24 perguntas · ${student.pontuacao_xp} XP`;
                item.append(name, progress);
                list.appendChild(item);
            });
        }

        const ranking = document.getElementById('teacherRanking');
        if (room.status === 'encerrada') {
            this.currentClosureReason = room.motivo_encerramento || 'tempo';
            this.renderRanking(ranking, data.ranking || []);
        } else {
            ranking.hidden = true;
            ranking.replaceChildren();
        }
    }

    renderRanking(target, items) {
        target.hidden = false;
        target.replaceChildren();
        const heading = document.createElement('h3');
        heading.textContent = 'Ranking final — XP conquistada';
        target.appendChild(heading);
        if (!items.length) {
            const empty = document.createElement('p');
            empty.className = 'muted';
            empty.textContent = 'Nenhum resultado foi registrado.';
            target.appendChild(empty);
            return;
        }

        const list = document.createElement('ol');
        list.className = 'classroom-ranking-list';
        items.forEach((student) => {
            const item = document.createElement('li');
            const identity = document.createElement('div');
            const name = document.createElement('strong');
            name.textContent = student.nome;
            const detail = document.createElement('small');
            const status = student.status === 'tempo_esgotado'
                ? (this.currentClosureReason === 'professor' ? 'Encerrado pelo professor' : 'Tempo encerrado')
                : 'Concluiu';
            detail.textContent = `${status} · ${student.acertos}/24 acertos · ${student.respostas}/24 respondidas`;
            identity.append(name, detail);
            const points = document.createElement('b');
            points.textContent = `${student.pontuacao_xp} XP`;
            item.append(identity, points);
            list.appendChild(item);
        });
        target.appendChild(list);
        const note = document.createElement('p');
        note.className = 'muted';
        note.textContent = 'O ranking considera a XP acumulada até o encerramento; em caso de empate, vence quem teve mais acertos.';
        target.appendChild(note);
    }

    renderStudent(data) {
        const room = data.room;
        const joinPanel = document.getElementById('studentJoinPanel');
        const waitingPanel = document.getElementById('studentWaitingPanel');
        const quiz = window.geneticsQuizController;

        if (!room) {
            joinPanel.hidden = false;
            waitingPanel.hidden = true;
            this.timerDeadlineAt = null;
            return;
        }

        const participant = data.participant || {};
        document.getElementById('studentRoomCode').textContent = room.codigo;
        document.getElementById('studentRoomTeacher').textContent = `Professor(a): ${room.professor_nome}`;
        joinPanel.hidden = room.status !== 'encerrada';
        waitingPanel.hidden = false;
        const timer = document.getElementById('studentRoomTimer');

        if (room.status === 'aguardando') {
            this.timerDeadlineAt = null;
            timer.hidden = true;
            document.getElementById('studentRoomStatus').textContent = 'Você está na sala de espera. O quiz começará quando o professor liberar.';
            document.getElementById('studentRoomProgress').textContent = 'O quiz individual fica bloqueado enquanto você aguarda. Não feche esta página; ela será atualizada automaticamente.';
            this.setIndividualQuizMode('waiting');
            if (quiz && quiz.roomId !== null) quiz.suspendForWaitingRoom();
            return;
        }

        if (room.status === 'pausada') {
            this.timerDeadlineAt = null;
            timer.hidden = false;
            timer.textContent = `Quiz pausado · tempo restante: ${this.formatDuration(room.segundos_restantes)}`;
            document.getElementById('studentRoomStatus').textContent = 'O professor pausou o quiz. As perguntas estão bloqueadas até a retomada.';
            document.getElementById('studentRoomProgress').textContent = `Seu progresso está salvo: ${participant.answered_count || 0}/24 perguntas · ${participant.total_xp || 0} XP.`;
            if (quiz && Number(quiz.roomId) !== Number(room.id)) {
                this.setIndividualQuizMode('room');
                quiz.startQuiz(Number(room.id), { participant, answers: data.answers || [] });
            }
            if (quiz) quiz.setRoomPaused(true);
            return;
        }

        if (room.status === 'em_andamento') {
            timer.hidden = false;
            this.syncCountdown(room.segundos_restantes);
            document.getElementById('studentRoomStatus').textContent = 'O professor liberou o quiz! Responda antes que o tempo termine.';
            document.getElementById('studentRoomProgress').textContent = `Seu progresso: ${participant.answered_count || 0}/24 perguntas · ${participant.total_xp || 0} XP.`;
            if (quiz && Number(quiz.roomId) !== Number(room.id)) {
                this.setIndividualQuizMode('room');
                quiz.startQuiz(Number(room.id), { participant, answers: data.answers || [] });
            }
            if (quiz) quiz.setRoomPaused(false);
            return;
        }

        this.timerDeadlineAt = null;
        timer.hidden = true;
        const closureReason = room.motivo_encerramento;
        if (closureReason === 'todos_concluiram') {
            document.getElementById('studentRoomStatus').textContent = participant.status === 'concluido'
                ? 'Todos os alunos terminaram! O ranking final foi fechado.'
                : 'A sala foi encerrada após a conclusão dos demais alunos. Sua pontuação está no ranking.';
        } else if (closureReason === 'professor') {
            document.getElementById('studentRoomStatus').textContent = 'O professor encerrou o quiz. Sua pontuação registrada está no ranking final.';
        } else {
            document.getElementById('studentRoomStatus').textContent = participant.status === 'concluido'
                ? 'Você concluiu o quiz. O ranking final está disponível.'
                : 'O tempo definido pelo professor terminou. Sua pontuação parcial foi registrada no ranking.';
        }
        document.getElementById('studentRoomProgress').textContent = `Resultado: ${participant.total_xp || 0} XP · ${participant.correct_count || 0}/24 acertos · ${participant.answered_count || 0}/24 respostas.`;
        if (quiz && this.finishedRoomDisplayedId !== Number(room.id)) {
            this.setIndividualQuizMode('finished');
            quiz.finishRoomQuiz(Number(room.id), participant, data.answers || [], closureReason);
            this.finishedRoomDisplayedId = Number(room.id);
        }
    }

    setIndividualQuizMode(mode) {
        const intro = document.getElementById('quizIntro');
        const game = document.getElementById('quizGame');
        const results = document.getElementById('quizResults');
        const startButton = document.getElementById('startQuiz');
        if (!intro || !game || !results) return;

        if (mode === 'waiting' || mode === 'room') {
            intro.hidden = true;
            results.hidden = true;
            if (mode === 'waiting') game.hidden = true;
            return;
        }

        if (mode === 'finished') {
            intro.hidden = true;
            game.hidden = true;
            return;
        }

        if (startButton) startButton.disabled = false;
        intro.hidden = false;
        game.hidden = true;
        results.hidden = true;
    }

    syncCountdown(secondsRemaining) {
        const seconds = Math.max(0, Number(secondsRemaining) || 0);
        this.timerDeadlineAt = Date.now() + seconds * 1000;
        this.updateCountdown();
    }

    formatDuration(totalSeconds) {
        const seconds = Math.max(0, Number(totalSeconds) || 0);
        const minutes = Math.floor(seconds / 60).toString().padStart(2, '0');
        const remainder = (seconds % 60).toString().padStart(2, '0');
        return `${minutes}:${remainder}`;
    }

    updateCountdown() {
        if (this.timerDeadlineAt === null) return;
        const seconds = Math.max(0, Math.ceil((this.timerDeadlineAt - Date.now()) / 1000));
        const minutesPart = Math.floor(seconds / 60).toString().padStart(2, '0');
        const secondsPart = (seconds % 60).toString().padStart(2, '0');
        const label = seconds > 0 ? `Tempo restante: ${minutesPart}:${secondsPart}` : 'Tempo encerrado. Finalizando a sala...';

        ['teacherRoomTimer', 'studentRoomTimer'].forEach((id) => {
            const element = document.getElementById(id);
            if (element && !element.hidden) element.textContent = label;
        });
    }

    setMessage(id, message, kind) {
        const target = document.getElementById(id);
        if (!target) return;
        target.textContent = message;
        target.className = kind ? `form-message alert ${kind}` : 'form-message';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.classroomPortalController = new ClassroomPortalController();
});
