# Deployment Host Choice — Version 2

**Decision date:** 2026-12-15  
**Status:** Local-first plan; reassess after the lab deployment

## Goal

Learn how Linux-based application deployment works by building and testing the deployment locally first. If a cloud deployment is wanted later, choose and integrate a suitable provider after the local setup is understood.

## Chosen approach

- **Host operating system:** Windows remains installed on the physical computer.
- **Hypervisor:** VirtualBox runs a Linux virtual machine on the Windows host.
- **VM lifecycle:** Vagrant provisions and manages the local VM.
- **Configuration management:** Ansible playbooks automate configuration inside the VM.

This keeps the lab on one existing computer and provides a place to practice a Linux server deployment without replacing the host operating system.

## Why not Proxmox?

Installing Proxmox directly would replace the current Windows installation, which is not desired. Running Proxmox nested inside a VirtualBox or VMware VM is possible in principle, but would add virtualization layers and consume extra resources. It is not necessary for the current goal of learning a basic Linux-based application deployment.

## Why not Terraform?

Terraform can manage VirtualBox through a provider, so it is not technically incapable of managing a local VM. However, Terraform is more commonly used in this project's considered alternatives for cloud platforms and virtualization environments such as vSphere or Proxmox. Its VirtualBox provider ecosystem is less central to the deployment path chosen here.

For a single VM on one local computer, Vagrant already fits the VM lifecycle workflow, while Ansible covers guest configuration. Adding Terraform would introduce another tool without a clear benefit for the current learning objective. This is a scope and tool-fit decision, not a claim that Terraform cannot manage VirtualBox.

## Future changes

The initial deployment target is local; Render, Neon, and other hosted providers are not part of this decision. Once the local deployment works, the project can assess moving it to a cloud provider.

Cloudflare Tunnel may be considered later to expose the local application. Public exposure is a separate decision and should happen only after reviewing production settings, secrets, access controls, and the application's reachable services.

## Implementation notes

- Ansible's control node is not natively supported on Windows; use WSL or another supported Unix-like control node.
- Keep VM resource allocation appropriate for the physical computer's available memory, CPU, and disk.
- Treat the VM as a learning environment, not a highly available production platform.
