@echo off
:: Navega ate a pasta do QEMU
cd /d "C:\Program Files\qemu\"

:: Define a prioridade do processo como ALTA para ganhar fluidez
start "QEMU_Linux" /High .\qemu-system-x86_64.exe -m 16G -accel whpx,kernel-irqchip=on -cpu Skylake-Client-v4 -smp 8,sockets=1,cores=8,threads=1 -device virtio-scsi-pci,id=scsi -drive file=\\.\PhysicalDrive2,format=raw,if=none,id=hd0,cache=writeback -device scsi-hd,drive=hd0,bootindex=0 -vga virtio -display sdl -device usb-ehci,id=usb -device usb-tablet -rtc base=localtime