import TrainingBoard from "@/components/trainings/training-board";
import type { TrainingBoardPageProps } from "@/components/trainings/training-board";

/**
 * Page of the "health and safety training" activity of the "communication
 * and training" SISAT module (literal 3.b): the yearly program of internal
 * or external trainings and their execution, kept in the trainings table.
 */
export default function HealthSafetyTraining(props: TrainingBoardPageProps) {
    return (
        <TrainingBoard
            {...props}
            description="Capacitación interna o externa dirigida al trabajador en materia de seguridad y salud en el trabajo."
        />
    );
}
