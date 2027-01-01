<style>
    .pw-stage-3d {
        perspective: 1300px;
    }

    .pw-tilt-3d {
        transform-style: preserve-3d;
        transition: transform 0.22s ease-out;
    }

    .pw-card-3d {
        transform-style: preserve-3d;
        transition: box-shadow 0.3s ease;
    }

    .pw-anim-active .pw-tilt-3d,
    .pw-anim-active .pw-card-3d {
        will-change: transform;
    }

    .pw-anim-active .pw-card-3d {
        animation: pwFloat3D 7s ease-in-out infinite;
    }

    .pw-anim-active .pw-delay-1 { animation-delay: -1.4s; }
    .pw-anim-active .pw-delay-2 { animation-delay: -2.8s; }
    .pw-anim-active .pw-delay-3 { animation-delay: -4.2s; }
    .pw-anim-active .pw-delay-4 { animation-delay: -5.6s; }

    .pw-depth-front {
        transform: translateZ(14px);
    }

    @keyframes pwFloat3D {
        0% {
            transform: rotateX(2.2deg) rotateY(-2.6deg) translateY(0px);
        }
        25% {
            transform: rotateX(1deg) rotateY(2.2deg) translateY(-4px);
        }
        50% {
            transform: rotateX(-2deg) rotateY(2.6deg) translateY(-2px);
        }
        75% {
            transform: rotateX(-1deg) rotateY(-2.2deg) translateY(-5px);
        }
        100% {
            transform: rotateX(2.2deg) rotateY(-2.6deg) translateY(0px);
        }
    }

    @media (max-width: 640px) {
        @keyframes pwFloat3D {
            0%, 100% { transform: rotateX(1.6deg) rotateY(-1.8deg) translateY(0px); }
            50% { transform: rotateX(-1.6deg) rotateY(1.8deg) translateY(-4px); }
        }
    }
</style>
